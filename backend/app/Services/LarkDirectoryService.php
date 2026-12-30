<?php

namespace App\Services;

use App\Jobs\SyncLarkUsers;
use App\Models\LarkUser;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class LarkDirectoryService
{
    private const TOKEN_KEY = 'lark.tenant_token';

    private const SYNC_LOCK_KEY = 'lark.directory.sync';

    private const STALE_MINUTES = 30;

    /**
     * @return list<array{open_id: string, name: string, email: string}>
     */
    public function users(): array
    {
        if (! LarkUser::query()->exists()) {
            $this->sync();
        } elseif ($this->isStale()) {
            SyncLarkUsers::dispatchAfterResponse();
        }

        return LarkUser::query()
            ->orderBy('name')
            ->get(['open_id', 'name', 'email'])
            ->map(fn (LarkUser $user) => [
                'open_id' => $user->open_id,
                'name' => $user->name,
                'email' => $user->email,
            ])
            ->all();
    }

    public function sync(): int
    {
        $lock = Cache::lock(self::SYNC_LOCK_KEY, 120);

        if (! $lock->get()) {
            return LarkUser::query()->count();
        }

        try {
            $remote = $this->fetchUsers();
            if ($remote === []) {
                return LarkUser::query()->count();
            }

            $syncedAt = now();

            DB::transaction(function () use ($remote, $syncedAt) {
                foreach ($remote as $user) {
                    LarkUser::query()->updateOrCreate(
                        ['open_id' => $user['open_id']],
                        [
                            'name' => $user['name'],
                            'email' => $user['email'],
                            'synced_at' => $syncedAt,
                        ],
                    );
                }

                LarkUser::query()
                    ->whereNotIn('open_id', array_column($remote, 'open_id'))
                    ->delete();
            });

            return count($remote);
        } finally {
            $lock->release();
        }
    }

    public function isStale(): bool
    {
        $syncedAt = LarkUser::query()->max('synced_at');

        return $syncedAt === null || now()->subMinutes(self::STALE_MINUTES)->greaterThan($syncedAt);
    }

    /**
     * @return list<array{open_id: string, name: string, email: string}>
     */
    private function fetchUsers(): array
    {
        $users = [];

        foreach ($this->departmentIds() as $departmentId) {
            foreach ($this->usersInDepartment($departmentId) as $user) {
                $users[$user['open_id']] = $user;
            }
        }

        $rows = array_values($users);
        usort($rows, fn (array $left, array $right) => strcasecmp($left['name'], $right['name']));

        return $rows;
    }

    /**
     * @return list<string>
     */
    private function departmentIds(): array
    {
        $ids = ['0'];
        $pageToken = null;

        do {
            $query = [
                'department_id' => '0',
                'page_size' => 50,
                'fetch_child' => 'true',
                'department_id_type' => 'open_department_id',
            ];

            if ($pageToken) {
                $query['page_token'] = $pageToken;
            }

            $payload = $this->get('/open-apis/contact/v3/departments/0/children', $query);
            $data = $payload['data'] ?? [];

            foreach ($data['items'] ?? [] as $department) {
                $id = $department['open_department_id'] ?? $department['department_id'] ?? null;
                if (is_string($id) && $id !== '') {
                    $ids[] = $id;
                }
            }

            $pageToken = ($data['has_more'] ?? false) ? ($data['page_token'] ?? null) : null;
        } while (is_string($pageToken) && $pageToken !== '');

        return array_values(array_unique($ids));
    }

    /**
     * @return list<array{open_id: string, name: string, email: string}>
     */
    private function usersInDepartment(string $departmentId): array
    {
        $users = [];
        $pageToken = null;

        do {
            $query = [
                'department_id' => $departmentId,
                'page_size' => 50,
                'user_id_type' => 'open_id',
                'department_id_type' => 'open_department_id',
            ];

            if ($pageToken) {
                $query['page_token'] = $pageToken;
            }

            $payload = $this->get('/open-apis/contact/v3/users/find_by_department', $query);
            $data = $payload['data'] ?? [];

            foreach ($data['items'] ?? [] as $item) {
                $openId = $item['open_id'] ?? null;
                $name = trim((string) ($item['name'] ?? ''));
                $email = trim((string) ($item['email'] ?? $item['enterprise_email'] ?? ''));

                if (! is_string($openId) || $openId === '' || $name === '' || $email === '') {
                    continue;
                }

                $users[] = [
                    'open_id' => $openId,
                    'name' => $name,
                    'email' => $email,
                ];
            }

            $pageToken = ($data['has_more'] ?? false) ? ($data['page_token'] ?? null) : null;
        } while (is_string($pageToken) && $pageToken !== '');

        return $users;
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private function get(string $path, array $query): array
    {
        $payload = $this->client()
            ->withToken($this->tenantToken())
            ->get($this->baseUrl().$path, $query)
            ->throw()
            ->json();

        if (! is_array($payload) || (int) ($payload['code'] ?? 1) !== 0) {
            throw new RuntimeException('Lark directory request failed.');
        }

        return $payload;
    }

    private function tenantToken(): string
    {
        $cached = Cache::get(self::TOKEN_KEY);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $appId = (string) config('services.lark.app_id');
        $appSecret = (string) config('services.lark.app_secret');

        if ($appId === '' || $appSecret === '') {
            throw new RuntimeException('Lark credentials are missing.');
        }

        $payload = $this->client()
            ->post($this->baseUrl().'/open-apis/auth/v3/tenant_access_token/internal', [
                'app_id' => $appId,
                'app_secret' => $appSecret,
            ])
            ->throw()
            ->json();

        $token = is_array($payload) ? ($payload['tenant_access_token'] ?? null) : null;
        if (! is_array($payload) || (int) ($payload['code'] ?? 1) !== 0 || ! is_string($token) || $token === '') {
            throw new RuntimeException('Lark tenant token request failed.');
        }

        $ttl = max(60, ((int) ($payload['expire'] ?? 7200)) - 120);
        Cache::put(self::TOKEN_KEY, $token, now()->addSeconds($ttl));

        return $token;
    }

    private function client(): PendingRequest
    {
        return Http::acceptJson()
            ->connectTimeout(3)
            ->timeout(15)
            ->retry([200, 500], 0, function (Throwable $exception) {
                return $exception instanceof ConnectionException
                    || ($exception instanceof RequestException && ($exception->response->serverError() || $exception->response->status() === 429));
            });
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('services.lark.api_base', 'https://open.larksuite.com'), '/');
    }
}

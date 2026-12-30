<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Part;
use App\Support\AppSettings;
use App\Support\AssetCatalog;
use App\Support\InventoryCatalog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    private const DASHBOARD_KEY = 'dashboard.summary';

    private const META_KEY = 'assets.meta';

    public function flush(): void
    {
        try {
            Cache::forget(self::DASHBOARD_KEY);
            Cache::forget(self::META_KEY);
        } catch (\Throwable) {
            // Saving assets must not fail just because cache is unavailable.
        }
    }

    public function dashboard(): array
    {
        return Cache::remember(self::DASHBOARD_KEY, now()->addMinutes(10), fn () => $this->buildDashboard());
    }

    public function meta(): array
    {
        return Cache::remember(self::META_KEY, now()->addMinutes(10), function () {
            return [
                'categories' => AppSettings::list('categories'),
                'statuses' => AppSettings::list('statuses'),
                'conditions' => AppSettings::list('conditions'),
                'departments' => AppSettings::list('departments'),
                'locations' => AppSettings::list('locations'),
                'companies' => collect(AssetCatalog::COMPANIES)->map(fn (array $company, string $key) => [
                    'value' => $key,
                    'name' => $company['name'],
                    'code' => $company['code'],
                ])->values(),
            ];
        });
    }

    public function query(array $filters): Builder
    {
        $query = Asset::query()->with('images');

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $query->where(function (Builder $query) use ($search) {
                foreach (['code', 'barcode', 'name', 'serial', 'brand', 'company', 'assigned_to', 'location', 'department', 'category', 'processor', 'processor_type', 'gpu', 'gpu_type', 'ram', 'storage', 'specs'] as $column) {
                    $query->orWhere($column, 'like', '%'.$search.'%');
                }
            });
        }

        foreach (['category', 'status', 'location', 'department', 'placement', 'company'] as $column) {
            $value = $filters[$column] ?? null;
            if (is_string($value) && $value !== '') {
                $query->where($column, $value);
            }
        }

        $categories = $filters['categories'] ?? null;
        if (is_array($categories) && $categories !== []) {
            $query->whereIn('category', $categories);
        }

        $sort = in_array($filters['sort'] ?? '', AssetCatalog::SORTS, true) ? $filters['sort'] : 'code';
        $direction = ($filters['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

        return $query->orderBy($sort, $direction);
    }

    public function paginate(array $filters): LengthAwarePaginator
    {
        $perPage = (int) ($filters['per_page'] ?? 10);
        $perPage = max(5, min($perPage, 100));

        return $this->query($filters)->paginate($perPage)->withQueryString();
    }

    public function create(array $data): Asset
    {
        return DB::transaction(function () use ($data) {
            $data = $this->withoutSharedAssignment($data);
            $code = $this->nextCode();
            $assigned = filled($data['assigned_to'] ?? null);

            $asset = Asset::query()->create([
                ...$this->attributes($data),
                'code' => $code,
                'barcode' => filled($data['barcode'] ?? null)
                    ? $data['barcode']
                    : $this->nextBarcode($data['category'], $data['purchase_date'], null, $data['company'] ?? 'aeris'),
                'specs' => Asset::specSummary($data),
                'processor' => $data['processor'] ?? null,
                'processor_type' => $data['processor_type'] ?? null,
                'ram' => $data['ram'] ?? null,
                'storage' => $data['storage'] ?? null,
                'gpu' => $data['gpu'] ?? null,
                'gpu_type' => $data['gpu_type'] ?? null,
                'placement' => $assigned ? 'assigned' : 'stock',
                'status' => $data['status'] ?? ($assigned ? 'Dipakai' : 'Tersedia'),
                'last_maintenance' => $data['purchase_date'],
            ]);

            $this->record($asset, 'new', 'Aset baru ditambahkan ke inventaris');
            if ($asset->assigned_to) {
                $this->record($asset, 'assign', "Diserahkan ke {$asset->assigned_to} ({$asset->department})");
            }

            $this->flush();

            return $asset->load('activities');
        });
    }

    public function update(Asset $asset, array $data): Asset
    {
        return DB::transaction(function () use ($asset, $data) {
            $data = $this->withoutSharedAssignment($data);
            $previousStatus = $asset->status;
            $previousAssignee = $asset->assigned_to;

            $attributes = $this->attributes($data);
            $submittedBarcode = $data['barcode'] ?? null;
            $company = $data['company'] ?? $asset->company ?? 'aeris';
            $identityChanged = $asset->category !== $data['category']
                || $asset->purchase_date?->toDateString() !== $data['purchase_date']
                || ($asset->company ?: 'aeris') !== $company;

            if (! filled($submittedBarcode) || ($identityChanged && $submittedBarcode === $asset->barcode)) {
                $attributes['barcode'] = $this->nextBarcode($data['category'], $data['purchase_date'], $asset->id, $company);
            } else {
                $attributes['barcode'] = $submittedBarcode;
            }
            if (array_key_exists('processor', $data) || array_key_exists('processor_type', $data) || array_key_exists('ram', $data) || array_key_exists('storage', $data) || array_key_exists('gpu', $data) || array_key_exists('gpu_type', $data) || array_key_exists('specs', $data)) {
                $attributes['processor'] = $data['processor'] ?? null;
                $attributes['processor_type'] = $data['processor_type'] ?? null;
                $attributes['ram'] = $data['ram'] ?? null;
                $attributes['storage'] = $data['storage'] ?? null;
                $attributes['gpu'] = $data['gpu'] ?? null;
                $attributes['gpu_type'] = $data['gpu_type'] ?? null;
                $attributes['specs'] = Asset::specSummary($data, $asset->specs);
            }
            if (in_array($asset->placement, ['stock', 'assigned'], true)) {
                $attributes['placement'] = filled($data['assigned_to'] ?? null) ? 'assigned' : 'stock';
            }

            $asset->update($attributes);

            if ($previousStatus !== $asset->status) {
                $type = match ($asset->status) {
                    'Perbaikan' => 'repair',
                    'Rusak' => 'broken',
                    'Dihapus' => 'dispose',
                    default => 'edit',
                };
                $this->record($asset, $type, "Status diubah: {$previousStatus} → {$asset->status}");
            }

            if ($previousAssignee !== $asset->assigned_to) {
                if ($asset->assigned_to) {
                    $this->record($asset, 'assign', "Diserahkan ke {$asset->assigned_to} ({$asset->department})");
                } else {
                    $who = $previousAssignee ?: 'pengguna sebelumnya';
                    $this->record($asset, 'return', "Dikembalikan oleh {$who} ke {$asset->location}");
                }
            }

            if ($previousStatus === $asset->status && $previousAssignee === $asset->assigned_to) {
                $this->record($asset, 'edit', 'Data aset diperbarui');
            }

            app(MediaStorage::class)->syncAssetMenu($asset->load('images'));

            $this->flush();

            return $asset->load('activities');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function withoutSharedAssignment(array $data): array
    {
        if (InventoryCatalog::isShared($data['category'] ?? null)) {
            $data['assigned_to'] = null;
        }

        return $data;
    }

    private function attributes(array $data): array
    {
        $assigned = filled($data['assigned_to'] ?? null);

        return [
            'name' => $data['name'],
            'category' => $data['category'],
            'brand' => $data['brand'],
            'company' => $data['company'] ?? 'aeris',
            'specs' => Asset::specSummary($data),
            'processor' => $data['processor'] ?? null,
            'processor_type' => $data['processor_type'] ?? null,
            'ram' => $data['ram'] ?? null,
            'storage' => $data['storage'] ?? null,
            'gpu' => $data['gpu'] ?? null,
            'gpu_type' => $data['gpu_type'] ?? null,
            'serial' => $data['serial'],
            'status' => $data['status'] ?? ($assigned ? 'Dipakai' : 'Tersedia'),
            'condition' => $data['condition'] ?? 'Baik',
            'department' => $data['department'] ?? 'IT',
            'assigned_to' => $assigned ? $data['assigned_to'] : null,
            'location' => filled($data['location'] ?? null) ? $data['location'] : 'Warehouse',
            'purchase_date' => $data['purchase_date'],
            'price' => filled($data['price'] ?? null) ? (int) $data['price'] : null,
            'warranty_end' => filled($data['warranty_end'] ?? null) ? $data['warranty_end'] : null,
        ];
    }

    private function nextCode(): string
    {
        $last = Asset::withTrashed()->lockForUpdate()->orderByDesc('id')->value('code');
        $number = $last ? ((int) substr($last, 4)) + 1 : 1;

        do {
            $code = sprintf('AST-%04d', $number);
            $number++;
        } while (Asset::withTrashed()->where('code', $code)->exists());

        return $code;
    }

    public function nextBarcode(string $category, string $purchaseDate, ?int $ignoreId = null, ?string $company = 'aeris'): string
    {
        $base = AssetCatalog::barcodeBase($category, $purchaseDate, $company);
        $candidate = $base;
        $suffix = 2;

        while (
            Asset::withTrashed()
                ->where('barcode', $candidate)
                ->when($ignoreId, fn (Builder $query) => $query->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $candidate = $base.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    public function nextPartBarcode(string $category, string $purchaseDate, ?int $ignoreId = null, ?string $company = 'aeris'): string
    {
        $base = AssetCatalog::partBarcodeBase($category, $purchaseDate, $company);
        $candidate = $base;
        $suffix = 2;

        while (
            Part::withTrashed()
                ->where('barcode', $candidate)
                ->when($ignoreId, fn (Builder $query) => $query->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $candidate = $base.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    private function record(Asset $asset, string $type, string $text): void
    {
        $asset->activities()->create([
            'type' => $type,
            'text' => $text,
            'occurred_on' => today()->toDateString(),
        ]);
    }

    private function buildDashboard(): array
    {
        $active = Asset::query()->where('status', '!=', 'Dihapus');
        $total = (clone $active)->count();
        $value = (int) (clone $active)->sum('price');
        $inUse = (clone $active)->where('status', 'Dipakai')->count();
        $available = (clone $active)->where('status', 'Tersedia')->count();
        $repair = (clone $active)->where('status', 'Perbaikan')->count();
        $broken = (clone $active)->where('status', 'Rusak')->count();
        $recent = (clone $active)->where('purchase_date', '>=', today()->subDays(90))->count();

        $counts = Asset::query()->selectRaw('category, count(*) as total')->where('status', '!=', 'Dihapus')->groupBy('category')->pluck('total', 'category');
        $deptCounts = Asset::query()
            ->selectRaw('department, count(*) as total')
            ->where('status', 'Dipakai')
            ->groupBy('department')
            ->pluck('total', 'department');
        $statusCounts = Asset::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return [
            'generated_at' => now()->toIso8601String(),
            'kpis' => [
                'total' => $total,
                'value' => $value,
                'average' => $total ? (int) round($value / $total) : 0,
                'in_use' => $inUse,
                'available' => $available,
                'repair' => $repair,
                'broken' => $broken,
                'attention' => $repair + $broken,
                'recent' => $recent,
                'disposed' => Asset::query()->where('status', 'Dihapus')->count(),
                'utilization' => $total ? (int) round($inUse / $total * 100) : 0,
            ],
            'trend' => $this->trend(),
            'categories' => collect(AssetCatalog::CATEGORIES)->map(fn ($name) => [
                'name' => $name,
                'count' => (int) ($counts[$name] ?? 0),
            ])->all(),
            'departments' => collect(AssetCatalog::DEPARTMENTS)
                ->map(fn ($name) => ['name' => $name, 'count' => (int) ($deptCounts[$name] ?? 0)])
                ->filter(fn ($row) => $row['count'] > 0)
                ->sortByDesc('count')
                ->values()
                ->all(),
            'statuses' => collect(AssetCatalog::STATUSES)->map(fn ($name) => [
                'name' => $name,
                'count' => (int) ($statusCounts[$name] ?? 0),
            ])->all(),
            'warranties' => $this->warranties(),
            'maintenance' => $this->maintenance(),
            'activities' => $this->activities(),
        ];
    }

    private function trend(): array
    {
        $start = today()->startOfMonth()->subMonths(11);
        $rows = Asset::query()
            ->where('purchase_date', '>=', $start->toDateString())
            ->selectRaw('DATE_FORMAT(purchase_date, "%Y-%m") as ym, COUNT(*) as units, COALESCE(SUM(price), 0) as value')
            ->groupByRaw('DATE_FORMAT(purchase_date, "%Y-%m")')
            ->get()
            ->keyBy('ym');

        $points = [];
        for ($i = 0; $i < 12; $i++) {
            $month = $start->copy()->addMonths($i);
            $key = $month->format('Y-m');
            $row = $rows->get($key);
            $points[] = [
                'month' => $key,
                'units' => (int) ($row->units ?? 0),
                'value' => (int) ($row->value ?? 0),
            ];
        }

        return $points;
    }

    private function warranties(): array
    {
        return Asset::query()
            ->where('status', '!=', 'Dihapus')
            ->whereBetween('warranty_end', [today()->toDateString(), today()->addDays((int) AppSettings::get('warranty_alert_days', 90))->toDateString()])
            ->orderBy('warranty_end')
            ->limit(30)
            ->get()
            ->map(fn (Asset $asset) => [
                'id' => $asset->id,
                'code' => $asset->code,
                'name' => $asset->name,
                'category' => $asset->category,
                'warranty_end' => $asset->warranty_end?->toDateString(),
                'days' => $asset->signedDays($asset->warranty_end),
            ])
            ->all();
    }

    private function maintenance(): array
    {
        $criticalDays = (int) AppSettings::get('maintenance_days_critical', 90);
        $normalDays = (int) AppSettings::get('maintenance_days', 180);

        return Asset::query()
            ->whereNotIn('status', ['Rusak', 'Dihapus'])
            ->whereNotNull('last_maintenance')
            ->where(function (Builder $query) use ($criticalDays, $normalDays) {
                $query->where(function (Builder $query) use ($criticalDays) {
                    $query->whereIn('category', ['Server', 'Network'])
                        ->whereDate('last_maintenance', '<', today()->subDays($criticalDays)->toDateString());
                })->orWhere(function (Builder $query) use ($normalDays) {
                    $query->whereNotIn('category', ['Server', 'Network'])
                        ->whereDate('last_maintenance', '<', today()->subDays($normalDays)->toDateString());
                });
            })
            ->orderBy('last_maintenance')
            ->limit(30)
            ->get()
            ->map(function (Asset $asset) {
                $next = $asset->nextMaintenance();

                return [
                    'id' => $asset->id,
                    'code' => $asset->code,
                    'name' => $asset->name,
                    'category' => $asset->category,
                    'location' => $asset->location,
                    'last_maintenance' => $asset->last_maintenance?->toDateString(),
                    'next_maintenance' => $next?->toDateString(),
                    'days_late' => $next ? abs($asset->signedDays($next)) : 0,
                ];
            })
            ->all();
    }

    private function activities(): array
    {
        return DB::table('asset_activities')
            ->join('assets', 'assets.id', '=', 'asset_activities.asset_id')
            ->where('asset_activities.occurred_on', '<=', today()->toDateString())
            ->orderByDesc('asset_activities.occurred_on')
            ->orderByDesc('asset_activities.id')
            ->limit(10)
            ->get([
                'asset_activities.type',
                'asset_activities.text',
                'asset_activities.occurred_on',
                'assets.id',
                'assets.code',
                'assets.name',
                'assets.category',
            ])
            ->map(fn ($row) => [
                'type' => $row->type,
                'text' => $row->text,
                'occurred_on' => Carbon::parse($row->occurred_on)->toDateString(),
                'asset' => [
                    'id' => $row->id,
                    'code' => $row->code,
                    'name' => $row->name,
                    'category' => $row->category,
                ],
            ])
            ->all();
    }
}

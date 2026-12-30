<?php

namespace App\Support;

use App\Models\AppSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class AppSettings
{
    public const CACHE_KEY = 'app.settings';

    /**
     * @var list<string>
     */
    public const LIST_KEYS = [
        'categories',
        'statuses',
        'conditions',
        'departments',
        'locations',
        'part_categories',
        'processors',
        'processor_types',
        'gpus',
        'gpu_types',
        'rams',
        'storages',
        'handover_reasons',
        'repair_statuses',
    ];

    /**
     * @var list<string>
     */
    public const REQUIRED_LISTS = [
        'categories',
        'statuses',
        'conditions',
        'departments',
        'locations',
        'part_categories',
        'handover_reasons',
        'repair_statuses',
    ];

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'default_company' => 'aeris',
            'default_location' => 'Warehouse',
            'default_department' => 'IT',
            'default_status' => 'Tersedia',
            'default_condition' => 'Baik',
            'default_part_category' => 'RAM',
            'default_currency' => 'IDR',
            'default_payment_method' => 'cc',
            'warranty_years' => 3,
            'warranty_alert_days' => 90,
            'subscription_reminder_days' => [30, 14, 7],
            'maintenance_days' => 180,
            'maintenance_days_critical' => 90,
            'lists' => [
                'categories' => AssetCatalog::CATEGORIES,
                'statuses' => AssetCatalog::STATUSES,
                'conditions' => AssetCatalog::CONDITIONS,
                'departments' => AssetCatalog::DEPARTMENTS,
                'locations' => AssetCatalog::LOCATIONS,
                'part_categories' => OperationsCatalog::PART_CATEGORIES,
                'processors' => ['AMD', 'Intel'],
                'processor_types' => [],
                'gpus' => ['NVIDIA', 'AMD', 'Intel'],
                'gpu_types' => [],
                'rams' => ['4GB', '8GB', '16GB', '32GB', '64GB'],
                'storages' => ['256GB', '512GB', '1TB'],
                'handover_reasons' => ['Resign', 'Lainnya'],
                'repair_statuses' => ['Dalam proses', 'Tidak bisa diperbaiki'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        try {
            return Cache::remember(self::CACHE_KEY, now()->addMinutes(10), fn () => self::read());
        } catch (\Throwable) {
            return self::read();
        }
    }

    /**
     * @return list<string>
     */
    public static function list(string $group): array
    {
        $lists = self::all()['lists'] ?? [];

        return is_array($lists[$group] ?? null) ? array_values($lists[$group]) : [];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::all()[$key] ?? $default;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public static function save(array $payload): array
    {
        $normalized = self::normalize($payload);
        self::persist($normalized);

        return $normalized;
    }

    /**
     * @return array<string, mixed>
     */
    public static function addOption(string $group, string $value): array
    {
        self::assertGroup($group);

        $value = self::cleanValue($value);
        if ($value === '') {
            throw ValidationException::withMessages(['value' => 'Nilai wajib diisi.']);
        }

        $settings = self::all();
        $lists = $settings['lists'];
        if (! in_array($value, $lists[$group], true)) {
            if (count($lists[$group]) >= 100) {
                throw ValidationException::withMessages(['value' => 'Daftar ini sudah mencapai batas 100 pilihan.']);
            }
            $lists[$group][] = $value;
        }

        $settings['lists'] = $lists;
        self::persist($settings);

        return $settings;
    }

    /**
     * @return array<string, mixed>
     */
    public static function removeOption(string $group, string $value): array
    {
        self::assertGroup($group);

        $settings = self::all();
        $lists = $settings['lists'];
        $lists[$group] = array_values(array_filter(
            $lists[$group],
            fn (string $item) => $item !== $value,
        ));

        if (in_array($group, self::REQUIRED_LISTS, true) && $lists[$group] === []) {
            throw ValidationException::withMessages(['value' => 'Daftar ini harus punya minimal satu pilihan.']);
        }

        $settings['lists'] = $lists;
        self::persist(self::normalize($settings));

        return self::all();
    }

    public static function flush(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (\Throwable) {
            // Settings reads can fall back to the database.
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function read(): array
    {
        $stored = AppSetting::query()->value('payload');

        return self::normalize(is_array($stored) ? $stored : []);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private static function persist(array $payload): void
    {
        $row = AppSetting::query()->first();

        if ($row) {
            $row->update(['payload' => $payload]);
        } else {
            AppSetting::query()->create(['payload' => $payload]);
        }

        self::flush();
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public static function normalize(array $payload): array
    {
        $defaults = self::defaults();
        $lists = [];

        foreach (self::LIST_KEYS as $group) {
            $source = $payload['lists'][$group] ?? $defaults['lists'][$group];
            $lists[$group] = self::cleanList(is_array($source) ? $source : $defaults['lists'][$group]);

            if (in_array($group, self::REQUIRED_LISTS, true) && $lists[$group] === []) {
                $lists[$group] = $defaults['lists'][$group];
            }
        }

        $company = strtolower((string) ($payload['default_company'] ?? $defaults['default_company']));
        if (! array_key_exists($company, AssetCatalog::COMPANIES)) {
            $company = $defaults['default_company'];
        }

        $currency = strtoupper((string) ($payload['default_currency'] ?? $defaults['default_currency']));
        if (! in_array($currency, OperationsCatalog::CURRENCIES, true)) {
            $currency = $defaults['default_currency'];
        }

        $payment = strtolower((string) ($payload['default_payment_method'] ?? $defaults['default_payment_method']));
        if (! in_array($payment, OperationsCatalog::PAYMENT_METHODS, true)) {
            $payment = $defaults['default_payment_method'];
        }

        $reminderDays = self::cleanDays($payload['subscription_reminder_days'] ?? $defaults['subscription_reminder_days']);

        return [
            'default_company' => $company,
            'default_location' => self::pick($payload['default_location'] ?? null, $lists['locations'], $defaults['default_location']),
            'default_department' => self::pick($payload['default_department'] ?? null, $lists['departments'], $defaults['default_department']),
            'default_status' => self::pick($payload['default_status'] ?? null, $lists['statuses'], $defaults['default_status']),
            'default_condition' => self::pick($payload['default_condition'] ?? null, $lists['conditions'], $defaults['default_condition']),
            'default_part_category' => self::pick($payload['default_part_category'] ?? null, $lists['part_categories'], $defaults['default_part_category']),
            'default_currency' => $currency,
            'default_payment_method' => $payment,
            'warranty_years' => self::clampInt($payload['warranty_years'] ?? $defaults['warranty_years'], 1, 10, $defaults['warranty_years']),
            'warranty_alert_days' => self::clampInt($payload['warranty_alert_days'] ?? $defaults['warranty_alert_days'], 7, 365, $defaults['warranty_alert_days']),
            'subscription_reminder_days' => $reminderDays,
            'maintenance_days' => self::clampInt($payload['maintenance_days'] ?? $defaults['maintenance_days'], 30, 730, $defaults['maintenance_days']),
            'maintenance_days_critical' => self::clampInt($payload['maintenance_days_critical'] ?? $defaults['maintenance_days_critical'], 14, 365, $defaults['maintenance_days_critical']),
            'lists' => $lists,
        ];
    }

    /**
     * @param  list<mixed>  $values
     * @return list<string>
     */
    private static function cleanList(array $values): array
    {
        $clean = [];

        foreach ($values as $value) {
            if (! is_string($value) && ! is_numeric($value)) {
                continue;
            }

            $item = self::cleanValue((string) $value);
            if ($item === '' || in_array($item, $clean, true)) {
                continue;
            }

            $clean[] = $item;
            if (count($clean) >= 100) {
                break;
            }
        }

        return $clean;
    }

    private static function cleanValue(string $value): string
    {
        return mb_substr(trim($value), 0, 80);
    }

    /**
     * @param  list<string>  $options
     */
    private static function pick(mixed $value, array $options, string $fallback): string
    {
        $value = is_string($value) ? trim($value) : '';

        if ($value !== '' && in_array($value, $options, true)) {
            return $value;
        }

        if (in_array($fallback, $options, true)) {
            return $fallback;
        }

        return $options[0] ?? $fallback;
    }

    /**
     * @return list<int>
     */
    private static function cleanDays(mixed $value): array
    {
        $days = [];

        foreach (is_array($value) ? $value : [] as $day) {
            $number = (int) $day;
            if ($number < 1 || $number > 365 || in_array($number, $days, true)) {
                continue;
            }
            $days[] = $number;
        }

        rsort($days);

        return $days === [] ? [30, 14, 7] : array_slice($days, 0, 5);
    }

    private static function clampInt(mixed $value, int $min, int $max, int $fallback): int
    {
        if (! is_numeric($value)) {
            return $fallback;
        }

        return max($min, min($max, (int) $value));
    }

    private static function assertGroup(string $group): void
    {
        if (! in_array($group, self::LIST_KEYS, true)) {
            throw ValidationException::withMessages(['group' => 'Daftar pilihan tidak dikenali.']);
        }
    }
}

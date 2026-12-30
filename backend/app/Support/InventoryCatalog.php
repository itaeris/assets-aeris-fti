<?php

namespace App\Support;

class InventoryCatalog
{
    /**
     * @var array<string, array{label: string, categories: list<string>}>
     */
    public const GROUPS = [
        'laptop-pc' => ['label' => 'Laptop/PC', 'categories' => ['Laptop', 'PC Desktop']],
        'monitor' => ['label' => 'Monitor', 'categories' => ['Monitor']],
        'printer' => ['label' => 'Printer', 'categories' => ['Printer']],
        'network' => ['label' => 'Network', 'categories' => ['Network']],
        'server' => ['label' => 'Server', 'categories' => ['Server']],
        'ups' => ['label' => 'UPS', 'categories' => ['UPS']],
        'proyektor' => ['label' => 'Proyektor', 'categories' => ['Proyektor']],
        'peripheral' => ['label' => 'Peripheral', 'categories' => ['Peripheral']],
    ];

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::GROUPS);
    }

    public static function has(string $group): bool
    {
        return array_key_exists($group, self::GROUPS);
    }

    /**
     * @return list<string>
     */
    public static function categoriesFor(string $group): array
    {
        return self::GROUPS[$group]['categories'] ?? [];
    }

    public static function label(string $group): string
    {
        return self::GROUPS[$group]['label'] ?? $group;
    }

    public static function groupForCategory(?string $category): string
    {
        foreach (self::GROUPS as $group => $config) {
            if (in_array($category, $config['categories'], true)) {
                return $group;
            }
        }

        return 'peripheral';
    }

    public static function isShared(?string $category): bool
    {
        return in_array($category, ['Printer', 'Network', 'Server', 'UPS', 'Proyektor', 'Peripheral'], true);
    }

    public static function assetCategoryFromPart(?string $category): ?string
    {
        $value = strtolower(trim((string) $category));

        return match ($value) {
            'monitor', 'layar monitor' => 'Monitor',
            'ups' => 'UPS',
            'printer' => 'Printer',
            'network', 'jaringan' => 'Network',
            'server' => 'Server',
            'proyektor', 'projector' => 'Proyektor',
            'laptop' => 'Laptop',
            'pc', 'pc desktop', 'desktop' => 'PC Desktop',
            'peripheral' => 'Peripheral',
            default => null,
        };
    }
}

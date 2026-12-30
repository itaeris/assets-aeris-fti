<?php

namespace App\Support;

class MenuCatalog
{
    /**
     * @var array<string, string>
     */
    public const MENUS = [
        'overview' => 'Overview Dashboard',
        'stock-laptop' => 'Stock Laptop',
        'part-stock' => 'Part Stock',
        'part-history' => 'Part History',
        'hardware-asset' => 'Hardware Asset',
        'subscriptions' => 'Subscription & Licenses',
        'repaired-assets' => 'Repaired Assets',
        'complete-repaired' => 'Complete Repaired',
        'laptop-rental' => 'Laptop Rental',
        'handover-assets' => 'Handover Assets',
        'trash-bin' => 'Trash Bin',
    ];

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::MENUS);
    }

    /**
     * @return list<string>
     */
    public static function menusForPath(string $path): array
    {
        $path = trim($path, '/');

        return match (true) {
            $path === 'dashboard' => [],
            $path === 'overview' => ['overview'],
            str_starts_with($path, 'exports/') => [substr($path, strlen('exports/'))],
            $path === 'meta' => ['overview', 'stock-laptop', 'hardware-asset'],
            str_starts_with($path, 'stock-laptops') => ['stock-laptop'],
            str_starts_with($path, 'hardware-assets') => ['hardware-asset'],
            str_starts_with($path, 'assets') => ['overview', 'stock-laptop', 'hardware-asset', 'laptop-rental', 'handover-assets', 'repaired-assets', 'part-history'],
            str_starts_with($path, 'parts') => ['part-stock', 'part-history'],
            str_starts_with($path, 'part-installations') => ['part-history'],
            str_starts_with($path, 'subscriptions') || str_starts_with($path, 'exchange-rates') => ['subscriptions'],
            str_starts_with($path, 'repairs') => ['repaired-assets', 'complete-repaired'],
            str_starts_with($path, 'rentals') => ['laptop-rental'],
            str_starts_with($path, 'handovers') => ['handover-assets'],
            str_starts_with($path, 'trash') => ['trash-bin'],
            default => [],
        };
    }
};

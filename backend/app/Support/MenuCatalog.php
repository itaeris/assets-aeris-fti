<?php

namespace App\Support;

class MenuCatalog
{
    /**
     * @var array<string, string>
     */
    public const MENUS = [
        'overview' => 'Overview Dashboard',
        'laptop-pc' => 'Laptop/PC',
        'monitor' => 'Monitor',
        'printer' => 'Printer',
        'network' => 'Network',
        'server' => 'Server',
        'ups' => 'UPS',
        'proyektor' => 'Proyektor',
        'peripheral' => 'Peripheral',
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
            str_starts_with($path, 'exports/') => self::exportMenus(substr($path, strlen('exports/'))),
            $path === 'meta' => ['overview', ...InventoryCatalog::keys(), 'stock-laptop', 'hardware-asset', 'part-stock'],
            str_starts_with($path, 'inventory/') => [substr($path, strlen('inventory/'))],
            str_starts_with($path, 'inventory-items') => InventoryCatalog::keys(),
            str_starts_with($path, 'stock-laptops') => ['laptop-pc', 'stock-laptop'],
            str_starts_with($path, 'hardware-assets') => [...InventoryCatalog::keys(), 'hardware-asset'],
            str_starts_with($path, 'assets') => ['overview', ...InventoryCatalog::keys(), 'stock-laptop', 'hardware-asset', 'laptop-rental', 'handover-assets', 'repaired-assets', 'part-history'],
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

    /**
     * @return list<string>
     */
    private static function exportMenus(string $menu): array
    {
        if (InventoryCatalog::has($menu)) {
            return [$menu];
        }

        if ($menu === 'stock-laptop') {
            return ['laptop-pc', 'stock-laptop'];
        }

        if ($menu === 'hardware-asset') {
            return [...InventoryCatalog::keys(), 'hardware-asset'];
        }

        return [$menu];
    }
}

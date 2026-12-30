<?php

namespace App\Support;

use Illuminate\Support\Carbon;

class AssetCatalog
{
    public const CATEGORIES = [
        'Laptop', 'PC Desktop', 'Monitor', 'Printer', 'Server', 'Network', 'UPS', 'Proyektor', 'Peripheral',
    ];

    public const STATUSES = ['Tersedia', 'Dipakai', 'Perbaikan', 'Rusak', 'Dihapus'];

    public const CONDITIONS = ['Baik', 'Cukup', 'Buruk'];

    public const DEPARTMENTS = [
        'IT', 'Finance', 'HR', 'Marketing', 'Sales', 'Operasional', 'Legal', 'Direksi', 'Umum',
    ];

    public const LOCATIONS = [
        'Headquarter',
        'Warehouse',
        'Store & Area',
    ];

    public const SORTS = [
        'code', 'name', 'category', 'status', 'assigned_to', 'purchase_date', 'price', 'warranty_end',
    ];

    public const COMPANIES = [
        'aeris' => ['name' => 'Aeris', 'code' => 'AERIS'],
        'fti' => ['name' => 'From This Island', 'code' => 'FTI'],
    ];

    public static function companyCode(?string $company): string
    {
        $key = strtolower((string) $company);

        return self::COMPANIES[$key]['code'] ?? self::COMPANIES['aeris']['code'];
    }

    public static function companyName(?string $company): string
    {
        $key = strtolower((string) $company);

        return self::COMPANIES[$key]['name'] ?? self::COMPANIES['aeris']['name'];
    }

    public static function maintenanceInterval(string $category): int
    {
        return in_array($category, ['Server', 'Network'], true)
            ? (int) AppSettings::get('maintenance_days_critical', 90)
            : (int) AppSettings::get('maintenance_days', 180);
    }

    public static function barcodeType(string $category): string
    {
        return match ($category) {
            'Laptop' => 'LP',
            'PC Desktop' => 'PC',
            'Network' => 'NETWORK',
            'Printer' => 'PRINTER',
            'Peripheral' => 'PERIPHERAL',
            'Server' => 'SERVER',
            'Monitor' => 'MONITOR',
            'UPS' => 'UPS',
            'Proyektor' => 'PROYEKTOR',
            default => 'ASSET',
        };
    }

    public static function barcodeBase(string $category, string $purchaseDate, ?string $company = 'aeris'): string
    {
        return 'IT-'.self::companyCode($company).'-'.self::barcodeType($category).'-'.Carbon::parse($purchaseDate)->format('Ymd');
    }

    public static function partBarcodeType(string $category): string
    {
        $type = strtoupper((string) preg_replace('/[^A-Za-z0-9]+/', '-', trim($category)));
        $type = trim($type, '-');

        return $type !== '' ? substr($type, 0, 32) : 'PART';
    }

    public static function partBarcodeBase(string $category, string $purchaseDate, ?string $company = 'aeris'): string
    {
        return 'IT-'.self::companyCode($company).'-PART-'.self::partBarcodeType($category).'-'.Carbon::parse($purchaseDate)->format('Ymd');
    }
}

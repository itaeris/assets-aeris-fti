<?php

namespace App\Support;

class AssetCatalog
{
    public const CATEGORIES = [
        'Laptop', 'PC Desktop', 'Monitor', 'Printer', 'Server', 'Network', 'Proyektor', 'Peripheral',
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

    public static function maintenanceInterval(string $category): int
    {
        return in_array($category, ['Server', 'Network'], true) ? 90 : 180;
    }
}

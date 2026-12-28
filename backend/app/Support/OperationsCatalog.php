<?php

namespace App\Support;

class OperationsCatalog
{
    public const PLACEMENTS = ['stock', 'assigned', 'rented', 'repair', 'handover'];

    public const PART_CATEGORIES = ['RAM', 'SSD', 'HDD', 'GPU', 'Baterai', 'Keyboard', 'Layar', 'Charger', 'Lainnya'];

    public const BILLING_CYCLES = ['monthly', 'yearly'];

    public const COST_MODES = ['fixed', 'variable'];

    public const CURRENCIES = ['IDR', 'USD'];

    public const PAYMENT_METHODS = ['cc', 'va', 'qris'];

    public const SUBSCRIPTION_STATUSES = ['active', 'pending_stop', 'discontinued'];

    public const REPAIR_STATUSES = ['in_progress', 'unrepairable', 'completed'];

    public static function isUnrepairableStatus(?string $status): bool
    {
        return in_array($status, ['unrepairable', 'Tidak bisa diperbaiki'], true);
    }

    public const HANDOVER_REASONS = ['resign', 'other'];

    public const TRASH_TYPES = ['hardware', 'stock', 'part', 'subscription', 'repair', 'handover', 'rental', 'part_history'];
}

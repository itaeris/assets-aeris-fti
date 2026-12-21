<?php

use App\Models\Asset;
use App\Services\InventoryService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $inventory = app(InventoryService::class);

        Asset::withTrashed()
            ->orderBy('id')
            ->each(function (Asset $asset) use ($inventory): void {
                $asset->forceFill([
                    'barcode' => $inventory->nextBarcode(
                        $asset->category,
                        $asset->purchase_date?->toDateString() ?? now()->toDateString(),
                        $asset->id,
                    ),
                ])->save();
            });
    }

    public function down(): void
    {
        //
    }
};

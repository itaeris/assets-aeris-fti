<?php

use App\Models\Asset;
use App\Models\Part;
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

        Part::withTrashed()
            ->orderBy('id')
            ->each(function (Part $part) use ($inventory): void {
                $part->forceFill([
                    'barcode' => $inventory->nextPartBarcode(
                        $part->category,
                        $part->purchase_date?->toDateString() ?? now()->toDateString(),
                        $part->id,
                    ),
                ])->save();
            });
    }

    public function down(): void
    {
        //
    }
};

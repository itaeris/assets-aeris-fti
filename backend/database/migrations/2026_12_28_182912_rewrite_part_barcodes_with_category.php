<?php

use App\Models\Part;
use App\Services\InventoryService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $inventory = app(InventoryService::class);

        Part::withTrashed()
            ->orderBy('id')
            ->each(function (Part $part): void {
                $part->forceFill([
                    'barcode' => 'TMP-PART-'.$part->id,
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

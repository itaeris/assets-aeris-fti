<?php

use App\Models\Part;
use App\Services\InventoryService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parts', function (Blueprint $table) {
            $table->date('purchase_date')->nullable()->after('location');
            $table->string('barcode', 64)->nullable()->unique()->after('serial');
        });

        $inventory = app(InventoryService::class);

        Part::withTrashed()
            ->orderBy('id')
            ->each(function (Part $part) use ($inventory): void {
                $purchaseDate = $part->purchase_date?->toDateString()
                    ?? $part->created_at?->toDateString()
                    ?? now()->toDateString();

                $part->forceFill([
                    'purchase_date' => $purchaseDate,
                    'barcode' => $inventory->nextPartBarcode($part->category, $purchaseDate, $part->id),
                ])->save();
            });
    }

    public function down(): void
    {
        Schema::table('parts', function (Blueprint $table) {
            $table->dropUnique(['barcode']);
            $table->dropColumn(['purchase_date', 'barcode']);
        });
    }
};

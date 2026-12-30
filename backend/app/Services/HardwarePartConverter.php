<?php

namespace App\Services;

use App\Support\InventoryCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class HardwarePartConverter
{
    public function convert(): void
    {
        $parts = DB::table('parts')->whereNull('deleted_at')->orderBy('id')->get();

        foreach ($parts as $part) {
            $category = InventoryCatalog::assetCategoryFromPart($part->category);
            if ($category === null) {
                continue;
            }

            $this->convertPart($part, $category);
        }
    }

    private function convertPart(object $part, string $category): void
    {
        $quantity = max(1, (int) $part->quantity);
        $assigned = filled($part->assigned_to);
        $now = now();
        $firstAssetId = null;

        for ($unit = 1; $unit <= $quantity; $unit++) {
            $serial = $this->serial($part, $unit);
            $barcode = $this->barcode($part, $unit);

            if (DB::table('assets')->where('barcode', $barcode)->orWhere('serial', $serial)->exists()) {
                continue;
            }

            $assetId = DB::table('assets')->insertGetId([
                'code' => $this->nextAssetCode(),
                'barcode' => $barcode,
                'name' => $part->name,
                'category' => $category,
                'brand' => $this->brand($part->name),
                'company' => $part->company ?: 'aeris',
                'specs' => $part->spec,
                'serial' => $serial,
                'status' => $assigned ? 'Dipakai' : 'Tersedia',
                'placement' => $assigned ? 'assigned' : 'stock',
                'condition' => 'Baik',
                'department' => 'IT',
                'assigned_to' => $assigned ? $part->assigned_to : null,
                'location' => $part->location ?: 'Headquarter',
                'purchase_date' => $part->purchase_date ?: $now->toDateString(),
                'price' => null,
                'last_maintenance' => $part->purchase_date ?: $now->toDateString(),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('asset_activities')->insert([
                'asset_id' => $assetId,
                'type' => 'new',
                'text' => 'Dipindahkan dari Part Stock ke inventaris hardware',
                'occurred_on' => $now->toDateString(),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($assigned) {
                DB::table('asset_activities')->insert([
                    'asset_id' => $assetId,
                    'type' => 'assign',
                    'text' => "Diserahkan ke {$part->assigned_to} (IT)",
                    'occurred_on' => $now->toDateString(),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $firstAssetId ??= $assetId;
        }

        if ($firstAssetId === null) {
            return;
        }

        $this->moveImages((int) $part->id, $firstAssetId, $assigned ? 'hardware-asset' : 'stock-laptop');

        DB::table('label_prints')
            ->where('printable_type', 'part')
            ->where('printable_id', $part->id)
            ->update([
                'printable_type' => 'asset',
                'printable_id' => $firstAssetId,
            ]);

        DB::table('parts')->where('id', $part->id)->update([
            'deleted_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function serial(object $part, int $unit): string
    {
        $value = trim((string) $part->serial);
        $placeholder = $value === '' || in_array(strtolower($value), ['-', '—', 'n/a', 'na', 'none'], true);
        $base = $placeholder ? (string) $part->code : $value;

        if ($unit === 1 && ! DB::table('assets')->where('serial', $base)->exists()) {
            return $base;
        }

        $candidate = $unit === 1 ? $base : $base.'-'.$unit;
        $suffix = $unit;

        while (DB::table('assets')->where('serial', $candidate)->exists()) {
            $suffix++;
            $candidate = $base.'-'.$suffix;
        }

        return $candidate;
    }

    private function barcode(object $part, int $unit): string
    {
        $base = filled($part->barcode) ? (string) $part->barcode : (string) $part->code;

        if ($unit === 1 && ! DB::table('assets')->where('barcode', $base)->exists()) {
            return $base;
        }

        $candidate = $unit === 1 ? $base : $base.'-'.$unit;
        $suffix = $unit;

        while (DB::table('assets')->where('barcode', $candidate)->exists()) {
            $suffix++;
            $candidate = $base.'-'.$suffix;
        }

        return $candidate;
    }

    private function brand(string $name): string
    {
        $first = strtok(trim($name), " \t");

        return substr($first !== false && $first !== '' ? $first : $name, 0, 64);
    }

    private function nextAssetCode(): string
    {
        $last = DB::table('assets')->orderByDesc('id')->value('code');
        $number = $last ? ((int) substr((string) $last, 4)) + 1 : 1;

        do {
            $code = sprintf('AST-%04d', $number);
            $number++;
        } while (DB::table('assets')->where('code', $code)->exists());

        return $code;
    }

    private function moveImages(int $partId, int $assetId, string $menu): void
    {
        $root = rtrim((string) config('filesystems.asset_storage'), '/');
        $images = DB::table('part_images')->where('part_id', $partId)->orderBy('sort_order')->orderBy('id')->get();

        foreach ($images as $image) {
            $from = $root.'/'.$image->menu.'/'.$image->filename;
            $toDir = $root.'/'.$menu;
            $to = $toDir.'/'.$image->filename;
            File::ensureDirectoryExists($toDir);

            if (File::exists($from) && ! File::exists($to)) {
                File::move($from, $to);
            }

            $exists = DB::table('asset_images')
                ->where('asset_id', $assetId)
                ->where('filename', $image->filename)
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('asset_images')->insert([
                'asset_id' => $assetId,
                'menu' => $menu,
                'filename' => $image->filename,
                'original_name' => $image->original_name,
                'sort_order' => $image->sort_order,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}

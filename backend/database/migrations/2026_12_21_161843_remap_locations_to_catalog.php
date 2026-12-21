<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $warehouse = ['Gudang IT', 'Ruang Servis IT', 'Ruang Server', 'Warehouse'];

        DB::table('assets')
            ->whereIn('location', $warehouse)
            ->update(['location' => 'Warehouse']);

        DB::table('assets')
            ->where(function ($query) {
                $query->whereNull('location')
                    ->orWhereNotIn('location', ['Headquarter', 'Warehouse', 'Store & Area']);
            })
            ->update(['location' => 'Headquarter']);

        DB::table('parts')
            ->where(function ($query) {
                $query->whereNull('location')
                    ->orWhere('location', 'Gudang IT')
                    ->orWhereNotIn('location', ['Headquarter', 'Warehouse', 'Store & Area']);
            })
            ->update(['location' => 'Warehouse']);

        Cache::forget('assets.meta');
        Cache::forget('dashboard.summary');
    }

    public function down(): void
    {
        //
    }
};

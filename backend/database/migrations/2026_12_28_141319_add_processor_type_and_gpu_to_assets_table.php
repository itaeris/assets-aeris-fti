<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->string('processor_type', 120)->nullable()->after('processor');
            $table->string('gpu', 64)->nullable()->after('storage');
            $table->string('gpu_type', 120)->nullable()->after('gpu');
        });

        foreach (DB::table('assets')->whereNotNull('processor')->get(['id', 'processor']) as $asset) {
            $processor = trim((string) $asset->processor);
            if ($processor === '') {
                continue;
            }

            $brand = null;
            if (preg_match('/\bAMD\b/i', $processor) === 1) {
                $brand = 'AMD';
            } elseif (preg_match('/\bIntel\b/i', $processor) === 1) {
                $brand = 'Intel';
            }

            DB::table('assets')->where('id', $asset->id)->update([
                'processor' => $brand ?? $processor,
                'processor_type' => $processor,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn(['processor_type', 'gpu', 'gpu_type']);
        });
    }
};

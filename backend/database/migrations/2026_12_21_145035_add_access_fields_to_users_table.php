<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 16)->default('user')->after('password');
            $table->json('menu_permissions')->nullable()->after('role');
            $table->boolean('is_active')->default(true)->after('menu_permissions');
            $table->string('api_token', 64)->nullable()->unique()->after('is_active');
        });

        DB::table('users')->where('email', 'andi.pratama@asetit.local')->update([
            'role' => 'admin',
            'menu_permissions' => json_encode([
                'overview',
                'stock-laptop',
                'part-stock',
                'part-history',
                'hardware-asset',
                'subscriptions',
                'repaired-assets',
                'complete-repaired',
                'laptop-rental',
                'handover-assets',
                'trash-bin',
            ]),
            'is_active' => true,
        ]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['api_token']);
            $table->dropColumn(['role', 'menu_permissions', 'is_active', 'api_token']);
        });
    }
};

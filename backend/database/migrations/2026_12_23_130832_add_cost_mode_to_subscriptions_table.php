<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->string('cost_mode', 16)->default('fixed')->after('billing_cycle');
        });

        DB::table('subscriptions')
            ->where(function ($query) {
                $query->where('name', 'like', '%Vercel%')
                    ->orWhere('vendor', 'like', '%Vercel%')
                    ->orWhere('name', 'like', '%Supabase%')
                    ->orWhere('vendor', 'like', '%Supabase%');
            })
            ->update(['cost_mode' => 'variable']);
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn('cost_mode');
        });
    }
};

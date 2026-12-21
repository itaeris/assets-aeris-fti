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
            $table->string('website_url', 500)->nullable()->after('vendor');
            $table->string('usage_reason', 500)->nullable()->after('website_url');
        });

        DB::table('subscriptions')
            ->whereNull('website_url')
            ->where('notes', 'like', 'http%')
            ->update(['website_url' => DB::raw('notes')]);
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn(['website_url', 'usage_reason']);
        });
    }
};

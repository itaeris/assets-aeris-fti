<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->string('processor', 120)->nullable()->after('specs');
            $table->string('ram', 64)->nullable()->after('processor');
            $table->string('storage', 64)->nullable()->after('ram');
        });
    }

    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn(['processor', 'ram', 'storage']);
        });
    }
};

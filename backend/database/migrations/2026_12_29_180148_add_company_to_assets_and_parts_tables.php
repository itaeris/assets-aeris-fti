<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->string('company', 16)->default('aeris')->after('brand');
        });

        Schema::table('parts', function (Blueprint $table) {
            $table->string('company', 16)->default('aeris')->after('category');
        });
    }

    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn('company');
        });

        Schema::table('parts', function (Blueprint $table) {
            $table->dropColumn('company');
        });
    }
};

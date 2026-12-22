<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('part_installations', function (Blueprint $table) {
            $table->dropForeign(['part_id']);
        });

        Schema::table('part_installations', function (Blueprint $table) {
            $table->foreignId('part_id')->nullable()->change();
            $table->foreign('part_id')->references('id')->on('parts')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('part_installations', function (Blueprint $table) {
            $table->dropForeign(['part_id']);
        });

        Schema::table('part_installations', function (Blueprint $table) {
            $table->foreignId('part_id')->nullable(false)->change();
            $table->foreign('part_id')->references('id')->on('parts')->restrictOnDelete();
        });
    }
};

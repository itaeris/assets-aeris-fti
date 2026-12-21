<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('part_installations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('part_id')->constrained()->restrictOnDelete();
            $table->foreignId('asset_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->date('installed_on');
            $table->string('installed_by');
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('installed_on');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('part_installations');
    }
};

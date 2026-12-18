<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();
            $table->string('name');
            $table->string('category', 32);
            $table->string('brand', 64);
            $table->string('serial', 64)->unique();
            $table->string('status', 16);
            $table->string('condition', 16);
            $table->string('department', 32);
            $table->string('assigned_to')->nullable();
            $table->string('location');
            $table->date('purchase_date');
            $table->unsignedBigInteger('price');
            $table->date('warranty_end')->nullable();
            $table->date('last_maintenance')->nullable();
            $table->timestamps();

            $table->index(['status', 'category']);
            $table->index('department');
            $table->index('location');
            $table->index('warranty_end');
        });

        Schema::create('asset_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->string('type', 24);
            $table->string('text');
            $table->date('occurred_on');
            $table->timestamps();

            $table->index(['occurred_on', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_activities');
        Schema::dropIfExists('assets');
    }
};

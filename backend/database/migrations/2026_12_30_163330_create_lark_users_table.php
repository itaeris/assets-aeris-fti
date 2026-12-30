<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lark_users', function (Blueprint $table) {
            $table->id();
            $table->string('open_id', 64)->unique();
            $table->string('name');
            $table->string('email');
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->index('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lark_users');
    }
};

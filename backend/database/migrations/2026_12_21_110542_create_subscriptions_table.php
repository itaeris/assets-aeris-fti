<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('vendor');
            $table->string('department', 32);
            $table->string('billing_cycle', 16);
            $table->unsignedBigInteger('amount');
            $table->date('started_on');
            $table->date('next_due_on');
            $table->string('status', 24)->default('active');
            $table->string('decision', 16)->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'next_due_on']);
            $table->index('department');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};

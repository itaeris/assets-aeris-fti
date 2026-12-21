<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('repairs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->restrictOnDelete();
            $table->string('vendor');
            $table->date('started_on');
            $table->date('estimated_done_on')->nullable();
            $table->boolean('warranty_covered')->default(false);
            $table->unsignedBigInteger('cost')->default(0);
            $table->string('status', 24)->default('in_progress');
            $table->date('completed_on')->nullable();
            $table->date('paid_on')->nullable();
            $table->string('notes')->nullable();
            $table->string('previous_placement', 16)->nullable();
            $table->string('previous_status', 16)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'started_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('repairs');
    }
};

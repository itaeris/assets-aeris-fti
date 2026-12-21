<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rentals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->restrictOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained()->nullOnDelete();
            $table->string('borrower');
            $table->string('department', 32);
            $table->date('rented_on');
            $table->date('due_on');
            $table->date('returned_on')->nullable();
            $table->string('condition_out', 16);
            $table->string('condition_in', 16)->nullable();
            $table->string('notes')->nullable();
            $table->string('status', 16)->default('active');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'rented_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rentals');
    }
};

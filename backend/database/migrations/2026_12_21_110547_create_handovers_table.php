<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('handovers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->restrictOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained()->nullOnDelete();
            $table->string('employee_name');
            $table->string('department', 32);
            $table->string('reason', 16);
            $table->date('received_on');
            $table->string('notes')->nullable();
            $table->boolean('returned_to_stock')->default(false);
            $table->boolean('account_deactivated')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['reason', 'received_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('handovers');
    }
};

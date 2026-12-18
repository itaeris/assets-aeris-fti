<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->string('borrower');
            $table->string('department', 32);
            $table->string('purpose');
            $table->date('borrowed_on');
            $table->date('due_on');
            $table->date('returned_on')->nullable();
            $table->string('status', 16);
            $table->timestamps();
        });

        Schema::create('maintenance_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 16);
            $table->date('scheduled_on');
            $table->date('completed_on')->nullable();
            $table->string('status', 16);
            $table->string('technician');
            $table->string('notes');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_jobs');
        Schema::dropIfExists('loans');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->string('barcode', 64)->nullable()->unique()->after('code');
            $table->text('specs')->nullable()->after('brand');
            $table->string('placement', 16)->default('stock')->after('status');
            $table->foreignId('employee_id')->nullable()->after('assigned_to')->constrained()->nullOnDelete();
            $table->softDeletes();

            $table->index('placement');
        });
    }

    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('employee_id');
            $table->dropUnique(['barcode']);
            $table->dropIndex(['placement']);
            $table->dropColumn(['barcode', 'specs', 'placement', 'deleted_at']);
        });
    }
};

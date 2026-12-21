<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->string('currency', 3)->default('IDR')->after('billing_cycle');
            $table->decimal('amount', 14, 2)->change();
        });

        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->string('currency', 3)->default('IDR')->after('subscription_id');
            $table->decimal('amount', 14, 2)->change();
        });
    }

    public function down(): void
    {
        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->dropColumn('currency');
            $table->unsignedBigInteger('amount')->change();
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn('currency');
            $table->unsignedBigInteger('amount')->change();
        });
    }
};

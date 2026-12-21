<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $subscriptions = DB::table('subscriptions')->whereNull('deleted_at')->get();

        foreach ($subscriptions as $subscription) {
            $alreadyPaid = DB::table('subscription_payments')
                ->where('subscription_id', $subscription->id)
                ->exists();

            if ($alreadyPaid) {
                continue;
            }

            DB::table('subscription_payments')->insert([
                'subscription_id' => $subscription->id,
                'currency' => $subscription->currency ?? 'IDR',
                'payment_method' => $subscription->payment_method,
                'paid_on' => $subscription->started_on,
                'amount' => $subscription->amount,
                'period_start' => $subscription->started_on,
                'period_end' => $subscription->next_due_on,
                'notes' => 'Pembayaran otomatis saat langganan dibuat',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('subscription_payments')
            ->where('notes', 'Pembayaran otomatis saat langganan dibuat')
            ->delete();
    }
};

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CurrentDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->upsert('users', 'email', [
            [
                'id' => 1,
                'name' => 'Andi Pratama',
                'email' => 'andi.pratama@asetit.local',
                'password' => '$2y$12$uIIp.y2QJb3oeNDfLaFbee0hBBL89c74xnIiVbNesSRITHCZh0JqG',
                'role' => 'admin',
                'menu_permissions' => json_encode(['overview', 'stock-laptop', 'part-stock', 'part-history', 'hardware-asset', 'subscriptions', 'repaired-assets', 'complete-repaired', 'laptop-rental', 'handover-assets', 'trash-bin']),
                'is_active' => true,
                'created_at' => '2026-12-18 18:11:27',
                'updated_at' => '2026-12-21 16:24:12',
            ],
            [
                'id' => 2,
                'name' => 'Siti Rahma',
                'email' => 'siti.rahma@asetit.local',
                'password' => '$2y$12$1u9uHMWNUjgYYMyLZQV/bOvs2X5/13KtJcsBZoLo5dw.w2eijQxpe',
                'role' => 'user',
                'menu_permissions' => json_encode(['stock-laptop', 'part-stock']),
                'is_active' => true,
                'created_at' => '2026-12-21 14:53:29',
                'updated_at' => '2026-12-21 14:53:36',
            ],
        ]);

        $this->upsert('assets', 'code', [[
            'id' => 2,
            'code' => 'AST-0001',
            'barcode' => 'IT-AERIS-LP-20230509',
            'name' => 'Asus Zenbook 14 UM342Y',
            'category' => 'Laptop',
            'brand' => 'ASUS',
            'specs' => 'AMD Ryzen 7 7730U, 16GB, 512GB',
            'processor' => 'AMD',
            'processor_type' => 'AMD Ryzen 7 7730U',
            'ram' => '16GB',
            'storage' => '512GB',
            'serial' => '12MR3N0LP03D50412A',
            'status' => 'Tersedia',
            'placement' => 'stock',
            'condition' => 'Baik',
            'department' => 'IT',
            'assigned_to' => null,
            'employee_id' => null,
            'location' => 'Headquarter',
            'purchase_date' => '2023-05-09',
            'price' => 24999000,
            'warranty_end' => '2024-05-15',
            'last_maintenance' => '2023-05-09',
            'created_at' => '2026-12-21 14:44:24',
            'updated_at' => '2026-12-21 16:31:40',
            'deleted_at' => null,
        ]]);

        $this->upsert('parts', 'code', [[
            'id' => 1,
            'code' => 'PRT-0001',
            'name' => 'Hardisk WD Passport 2TB',
            'serial' => 'WX52A164L55P',
            'barcode' => 'IT-AERIS-PART-HDD-20261221',
            'category' => 'HDD',
            'spec' => 'Hardisk WD Passport 2TB',
            'quantity' => 1,
            'location' => 'Headquarter',
            'purchase_date' => '2026-12-21',
            'notes' => null,
            'created_at' => '2026-12-21 16:42:42',
            'updated_at' => '2026-12-21 16:46:35',
            'deleted_at' => null,
        ]]);

        $this->upsert('subscriptions', 'id', [
            $this->subscription(1, 'Cursor Ultra', 'Anysphere, Inc.', 'https://cursor.com', 'Agent coding AI', 'monthly', 'USD', 'cc', '200.00', '2026-11-30', '2027-01-30', '2026-12-21 13:22:26', '2026-12-21 13:50:32'),
            $this->subscription(2, 'VPN Plus', 'PT Teknologi Kreasi Digital', 'https://vpn.fornexteam.com', 'Kebutuhan port forward akses server dan backup apps database', 'monthly', 'IDR', 'qris', '150000.00', '2026-12-18', '2027-01-18', '2026-12-21 13:24:25', '2026-12-21 14:03:03'),
            $this->subscription(3, 'Vercel Pro', 'Vercel Inc.', 'https://vercel.com', 'Deployment apps', 'monthly', 'USD', 'cc', '80.00', '2026-12-11', '2027-01-08', '2026-12-21 13:40:29', '2026-12-21 13:49:17'),
            $this->subscription(4, 'Hostinger-VPS', 'PT. Web Media Technology Indonesia', 'https://hostinger.com', 'Kebutuhan IP Public untuk CI/CD to server kantor', 'monthly', 'USD', 'cc', '24.49', '2026-09-09', '2026-10-09', '2026-12-21 13:55:06', '2026-12-21 14:48:30'),
            $this->subscription(5, 'Supabase', 'Supabase Pte. Ltd.', 'https://supabase.com', 'Kebutuhan database for apps', 'monthly', 'USD', 'cc', '218.77', '2026-05-08', '2026-06-08', '2026-12-21 13:59:44', '2026-12-21 13:59:44'),
            $this->subscription(6, 'Shopify Basic Plan', 'Shopify', 'https://shopify.com', 'Website Store', 'yearly', 'USD', 'cc', '312.00', '2020-11-20', '2021-11-20', '2026-12-21 14:14:24', '2026-12-21 14:14:24'),
        ]);

        $this->upsert('subscription_payments', 'id', [
            $this->payment(1, 1, 'USD', 'cc', '2026-11-30', '200.00', '2026-11-30', '2027-01-30', '2026-12-21 13:26:15'),
            $this->payment(2, 2, 'IDR', 'qris', '2026-12-18', '150000.00', '2026-12-18', '2027-01-18', '2026-12-21 13:26:15'),
            $this->payment(3, 3, 'USD', 'cc', '2026-12-11', '80.00', '2026-12-11', '2027-01-08', '2026-12-21 13:40:29'),
            $this->payment(4, 4, 'USD', 'cc', '2026-09-09', '24.49', '2026-09-09', '2026-10-09', '2026-12-21 13:55:06'),
            $this->payment(5, 5, 'USD', 'cc', '2026-05-08', '218.77', '2026-05-08', '2026-06-08', '2026-12-21 13:59:44'),
            $this->payment(6, 6, 'USD', 'cc', '2020-11-20', '312.00', '2020-11-20', '2021-11-20', '2026-12-21 14:14:24'),
        ]);

        $this->upsert('subscription_reminders', 'id', [
            ['id' => 1, 'subscription_id' => 2, 'days_before' => 30, 'due_on' => '2027-01-18', 'sent_at' => '2026-12-21 13:24:25', 'created_at' => '2026-12-21 13:24:25', 'updated_at' => '2026-12-21 13:24:25'],
            ['id' => 2, 'subscription_id' => 3, 'days_before' => 30, 'due_on' => '2027-01-08', 'sent_at' => '2026-12-21 13:40:29', 'created_at' => '2026-12-21 13:40:29', 'updated_at' => '2026-12-21 13:40:29'],
        ]);

        $this->upsert('asset_activities', 'id', [
            ['id' => 2, 'asset_id' => 2, 'type' => 'new', 'text' => 'Aset baru ditambahkan ke inventaris', 'occurred_on' => '2026-12-21', 'created_at' => '2026-12-21 14:44:24', 'updated_at' => '2026-12-21 14:44:24'],
            ['id' => 3, 'asset_id' => 2, 'type' => 'edit', 'text' => 'Data aset diperbarui', 'occurred_on' => '2026-12-21', 'created_at' => '2026-12-21 16:23:47', 'updated_at' => '2026-12-21 16:23:47'],
            ['id' => 4, 'asset_id' => 2, 'type' => 'edit', 'text' => 'Data aset diperbarui', 'occurred_on' => '2026-12-21', 'created_at' => '2026-12-21 16:25:26', 'updated_at' => '2026-12-21 16:25:26'],
            ['id' => 5, 'asset_id' => 2, 'type' => 'edit', 'text' => 'Data aset diperbarui', 'occurred_on' => '2026-12-21', 'created_at' => '2026-12-21 16:26:14', 'updated_at' => '2026-12-21 16:26:14'],
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function upsert(string $table, string $key, array $rows): void
    {
        foreach ($rows as $row) {
            if (DB::table($table)->where($key, $row[$key])->exists()) {
                continue;
            }

            DB::table($table)->insert($row);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function subscription(int $id, string $name, string $vendor, string $url, string $reason, string $cycle, string $currency, string $method, string $amount, string $started, string $due, string $created, string $updated): array
    {
        return [
            'id' => $id,
            'name' => $name,
            'vendor' => $vendor,
            'website_url' => $url,
            'usage_reason' => $reason,
            'department' => 'IT',
            'billing_cycle' => $cycle,
            'currency' => $currency,
            'payment_method' => $method,
            'amount' => $amount,
            'started_on' => $started,
            'next_due_on' => $due,
            'status' => 'active',
            'decision' => null,
            'notes' => null,
            'created_at' => $created,
            'updated_at' => $updated,
            'deleted_at' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function payment(int $id, int $subscriptionId, string $currency, string $method, string $paidOn, string $amount, string $start, string $end, string $created): array
    {
        return [
            'id' => $id,
            'subscription_id' => $subscriptionId,
            'currency' => $currency,
            'payment_method' => $method,
            'paid_on' => $paidOn,
            'amount' => $amount,
            'period_start' => $start,
            'period_end' => $end,
            'notes' => 'Pembayaran otomatis saat langganan dibuat',
            'created_at' => $created,
            'updated_at' => $created,
        ];
    }
}

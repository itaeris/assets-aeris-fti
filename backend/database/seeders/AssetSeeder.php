<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\AssetActivity;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class AssetSeeder extends Seeder
{
    private int $state = 20261218;

    public function run(): void
    {
        $staff = [
            'IT' => ['Andi Pratama', 'Rizky Maulana', 'Dewi Lestari'],
            'Finance' => ['Budi Santoso', 'Siti Rahmawati', 'Hendra Wijaya'],
            'HR' => ['Rina Kusuma', 'Fajar Nugroho'],
            'Marketing' => ['Nadia Putri', 'Kevin Hartono', 'Ayu Wulandari'],
            'Sales' => ['Yoga Saputra', 'Melati Anggraini', 'Dimas Prasetyo'],
            'Operasional' => ['Agus Setiawan', 'Lina Marlina'],
            'Legal' => ['Teguh Santoso'],
            'Direksi' => ['Bambang Sutrisno', 'Maria Gunawan'],
        ];
        $locations = [
            'IT' => 'Headquarter', 'Finance' => 'Headquarter', 'HR' => 'Headquarter',
            'Marketing' => 'Headquarter', 'Sales' => 'Store & Area',
            'Operasional' => 'Headquarter', 'Legal' => 'Headquarter', 'Direksi' => 'Headquarter',
        ];
        $issues = [
            'Laptop' => ['Baterai menggembung', 'Layar berkedip', 'Keyboard tidak responsif'],
            'PC Desktop' => ['Power supply mati', 'Kipas berisik / overheat'],
            'Monitor' => ['Dead pixel', 'Port HDMI rusak'],
            'Printer' => ['Paper jam berulang', 'Hasil cetak bergaris'],
            'Server' => ['Disk RAID degraded', 'PSU redundan gagal'],
            'Network' => ['Port uplink error', 'Firmware crash berulang'],
            'Proyektor' => ['Lampu proyektor redup', 'Overheat setelah 30 menit'],
            'Peripheral' => ['Koneksi wireless putus-putus', 'Baterai UPS drop'],
        ];
        $models = [
            ['Dell Latitude 5440', 'Laptop', 'Dell', 18500000, 3, 'DL5440', 5, null],
            ['Lenovo ThinkPad T14 Gen 4', 'Laptop', 'Lenovo', 21000000, 3, 'LNT14', 4, null],
            ['MacBook Pro 14" M3', 'Laptop', 'Apple', 32000000, 1, 'C02MBP', 2, null],
            ['HP EliteBook 840 G10', 'Laptop', 'HP', 19500000, 3, 'HPE840', 3, null],
            ['Dell OptiPlex 7010 SFF', 'PC Desktop', 'Dell', 13500000, 3, 'DOP7010', 3, null],
            ['HP ProDesk 400 G9', 'PC Desktop', 'HP', 11000000, 3, 'HPD400', 2, null],
            ['LG 27UL500 27" 4K', 'Monitor', 'LG', 4200000, 3, 'LG27UL', 3, null],
            ['Dell P2423D 24" QHD', 'Monitor', 'Dell', 3600000, 3, 'DP2423', 3, null],
            ['Samsung S24C310 24"', 'Monitor', 'Samsung', 1900000, 3, 'SMS24C', 2, null],
            ['HP LaserJet Pro M404dn', 'Printer', 'HP', 6500000, 1, 'HPLJ404', 2, 'floor'],
            ['Epson L6290 EcoTank', 'Printer', 'Epson', 5200000, 2, 'EPL6290', 1, 'floor'],
            ['Dell PowerEdge R750', 'Server', 'Dell', 145000000, 3, 'DPE750', 1, 'server'],
            ['HPE ProLiant DL380 Gen10', 'Server', 'HPE', 120000000, 3, 'HPDL380', 1, 'server'],
            ['Cisco Catalyst 9200 48P', 'Network', 'Cisco', 52000000, 3, 'FOC9200', 1, 'server'],
            ['MikroTik CCR2004-16G', 'Network', 'MikroTik', 9500000, 1, 'MTCCR', 1, 'server'],
            ['Ubiquiti UniFi U6 Pro', 'Network', 'Ubiquiti', 3200000, 1, 'UBU6P', 2, 'ap'],
            ['Epson EB-X51', 'Proyektor', 'Epson', 7800000, 2, 'EPEBX51', 1, 'meeting'],
            ['BenQ MW560', 'Proyektor', 'BenQ', 6900000, 2, 'BQMW560', 1, 'meeting'],
            ['Logitech MX Keys + MX Master 3S', 'Peripheral', 'Logitech', 3300000, 1, 'LGMX', 1, null],
            ['Jabra Evolve2 65', 'Peripheral', 'Jabra', 3900000, 2, 'JBE265', 1, null],
            ['APC Smart-UPS 1500VA', 'Peripheral', 'APC', 8500000, 2, 'APCSMT', 1, 'server'],
        ];

        $today = today();
        $rows = [];

        foreach ($models as [$name, $category, $brand, $price, $years, $prefix, $count, $placement]) {
            for ($i = 0; $i < $count; $i++) {
                $row = [
                    'name' => $name,
                    'category' => $category,
                    'brand' => $brand,
                    'serial' => $prefix.'-'.$this->between(1000, 9999).$this->serialTail(),
                    'years' => $years,
                    'placement' => $placement,
                    'price' => (int) (round($price * (0.95 + $this->rand() * 0.1) / 1000) * 1000),
                ];

                if ($placement) {
                    $row['status'] = $this->rand() < 0.85 ? 'Dipakai' : 'Perbaikan';
                    $row['assigned_to'] = null;
                    $row['department'] = 'IT';
                    $row['location'] = match ($placement) {
                        'server' => 'Warehouse',
                        'ap' => 'Headquarter',
                        'meeting' => 'Headquarter',
                        'floor' => $locations[$dept = $this->pick(array_keys($locations))],
                        default => 'Warehouse',
                    };
                    if ($placement === 'floor') {
                        $row['department'] = $dept;
                    }
                    if ($placement === 'meeting') {
                        $row['department'] = 'Umum';
                    }
                    if ($row['status'] === 'Perbaikan') {
                        $row['location'] = 'Warehouse';
                    }
                } else {
                    $roll = $this->rand();
                    $row['status'] = $roll < 0.6 ? 'Dipakai' : ($roll < 0.8 ? 'Tersedia' : ($roll < 0.9 ? 'Perbaikan' : ($roll < 0.96 ? 'Rusak' : 'Dihapus')));
                    if ($row['status'] === 'Dipakai') {
                        $dept = $this->pick(array_keys($staff));
                        $row['department'] = $dept;
                        $row['assigned_to'] = $this->pick($staff[$dept]);
                        $row['location'] = $locations[$dept];
                    } else {
                        $row['department'] = 'IT';
                        $row['assigned_to'] = null;
                        $row['location'] = 'Warehouse';
                    }
                }

                $age = in_array($row['status'], ['Rusak', 'Dihapus'], true)
                    ? $this->between(900, 1600)
                    : ($this->rand() < 0.45 ? $this->between(10, 350) : $this->between(380, 1500));
                $purchase = $today->copy()->subDays($age);
                $row['purchase_date'] = $purchase->toDateString();
                $row['warranty_end'] = $purchase->copy()->addYears($years)->toDateString();
                $row['last_maintenance'] = $age < 30
                    ? $row['purchase_date']
                    : $today->copy()->subDays($this->between(5, min($age, 260)))->toDateString();
                $row['condition'] = match (true) {
                    in_array($row['status'], ['Rusak', 'Dihapus'], true) => 'Buruk',
                    $row['status'] === 'Perbaikan' => $this->pick(['Cukup', 'Buruk']),
                    $this->rand() < 0.8 => 'Baik',
                    default => 'Cukup',
                };
                $rows[] = $row;
            }
        }

        $adjusted = 0;
        foreach ($rows as &$row) {
            if ($row['status'] !== 'Dipakai' || $adjusted >= 5 || $adjusted % 1 && false) {
                continue;
            }
            if ($adjusted % 1 === 0 && $adjusted < 5) {
                $daysLeft = $this->between(7, 85);
                $end = $today->copy()->addDays($daysLeft);
                $purchase = $end->copy()->subYears($row['years']);
                if ($purchase->lte($today)) {
                    $row['purchase_date'] = $purchase->toDateString();
                    $row['warranty_end'] = $end->toDateString();
                    $adjusted++;
                }
            }
        }
        unset($row);

        usort($rows, fn ($a, $b) => $a['purchase_date'] <=> $b['purchase_date']);

        $inventory = app(\App\Services\InventoryService::class);

        foreach ($rows as $index => $row) {
            $asset = Asset::query()->create([
                'code' => sprintf('AST-%04d', $index + 1),
                'barcode' => $inventory->nextBarcode($row['category'], $row['purchase_date']),
                'name' => $row['name'],
                'category' => $row['category'],
                'brand' => $row['brand'],
                'serial' => $row['serial'],
                'status' => $row['status'],
                'condition' => $row['condition'],
                'department' => $row['department'],
                'assigned_to' => $row['assigned_to'],
                'location' => $row['location'],
                'purchase_date' => $row['purchase_date'],
                'price' => $row['price'],
                'warranty_end' => $row['warranty_end'],
                'last_maintenance' => $row['last_maintenance'],
            ]);

            $this->history($asset, $row, $staff, $issues, $today);
        }
    }

    private function history(Asset $asset, array $row, array $staff, array $issues, Carbon $today): void
    {
        $events = [[
            'date' => $row['purchase_date'],
            'type' => 'new',
            'text' => 'Aset diterima & dicatat (PO-'.substr($row['purchase_date'], 0, 4).'-'.substr($asset->code, -4).')',
        ]];

        $purchase = Carbon::parse($row['purchase_date']);
        if ($row['assigned_to']) {
            $date = $purchase->copy()->addDays($this->between(1, 5));
            $events[] = [
                'date' => ($date->gt($today) ? $today : $date)->toDateString(),
                'type' => 'assign',
                'text' => "Diserahkan ke {$row['assigned_to']} ({$row['department']})",
            ];
        } elseif ($row['placement']) {
            $date = $purchase->copy()->addDay();
            $events[] = [
                'date' => ($date->gt($today) ? $today : $date)->toDateString(),
                'type' => 'assign',
                'text' => "Dipasang di {$row['location']}",
            ];
        }

        if ($row['last_maintenance'] !== $row['purchase_date']) {
            $events[] = ['date' => $row['last_maintenance'], 'type' => 'maintenance', 'text' => 'Maintenance rutin & pembersihan'];
        }

        $everyone = array_merge(...array_values($staff));
        if ($row['status'] === 'Tersedia' && $purchase->lt($today->copy()->subDays(200)) && $this->rand() < 0.7) {
            $events[] = [
                'date' => $today->copy()->subDays($this->between(1, 45))->toDateString(),
                'type' => 'return',
                'text' => 'Dikembalikan oleh '.$this->pick($everyone).' ke Warehouse',
            ];
        }
        if ($row['status'] === 'Perbaikan') {
            $events[] = [
                'date' => $today->copy()->subDays($this->between(0, 14))->toDateString(),
                'type' => 'repair',
                'text' => 'Masuk perbaikan: '.$this->pick($issues[$row['category']]),
            ];
        }
        if ($row['status'] === 'Rusak') {
            $events[] = [
                'date' => $today->copy()->subDays($this->between(3, 60))->toDateString(),
                'type' => 'broken',
                'text' => 'Dilaporkan rusak: '.$this->pick($issues[$row['category']]),
            ];
        }
        if ($row['status'] === 'Dihapus') {
            $events[] = [
                'date' => $today->copy()->subDays($this->between(10, 90))->toDateString(),
                'type' => 'dispose',
                'text' => 'Dihapus dari inventaris (write-off)',
            ];
        }

        foreach ($events as $event) {
            AssetActivity::query()->create([
                'asset_id' => $asset->id,
                'type' => $event['type'],
                'text' => $event['text'],
                'occurred_on' => $event['date'],
            ]);
        }
    }

    private function rand(): float
    {
        $this->state = ($this->state * 1664525 + 1013904223) & 0x7FFFFFFF;

        return $this->state / 0x7FFFFFFF;
    }

    private function between(int $min, int $max): int
    {
        return $min + (int) floor($this->rand() * ($max - $min + 1));
    }

    private function pick(array $items): mixed
    {
        return $items[$this->between(0, count($items) - 1)];
    }

    private function serialTail(): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $tail = '';
        for ($i = 0; $i < 4; $i++) {
            $tail .= $chars[$this->between(0, strlen($chars) - 1)];
        }

        return $tail;
    }
}

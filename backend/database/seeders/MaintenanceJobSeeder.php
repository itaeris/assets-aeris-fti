<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\MaintenanceJob;
use Illuminate\Database\Seeder;

class MaintenanceJobSeeder extends Seeder
{
    public function run(): void
    {
        MaintenanceJob::query()->delete();

        $byCategory = Asset::query()->orderBy('id')->get()->groupBy('category');
        $pick = fn (string $category, int $index = 0) => $byCategory->get($category)?->get($index);
        $rows = [
            [$pick('Server'), 'Rutin', -20, null, 'Terlambat', 'Rizky Maulana', 'Pembersihan fan dan cek RAID belum dikerjakan'],
            [$pick('Network'), 'Rutin', -12, null, 'Terlambat', 'Andi Pratama', 'Update firmware switch tertunda'],
            [$pick('Printer', 0), 'Perbaikan', -5, null, 'Terlambat', 'Dewi Lestari', 'Roller aus, suku cadang belum datang'],
            [$pick('Laptop', 2), 'Rutin', 7, null, 'Terjadwal', 'Rizky Maulana', 'Pembersihan keyboard dan cek baterai'],
            [$pick('PC Desktop'), 'Rutin', 14, null, 'Terjadwal', 'Andi Pratama', 'Cek thermal paste dan backup disk'],
            [$pick('Proyektor'), 'Rutin', 21, null, 'Terjadwal', 'Dewi Lestari', 'Bersihkan filter debu ruang meeting'],
            [$pick('Server', 1), 'Rutin', -40, -38, 'Selesai', 'Rizky Maulana', 'Tes UPS dan ganti baterai CMOS'],
            [$pick('Monitor'), 'Perbaikan', -15, -13, 'Selesai', 'Dewi Lestari', 'Ganti kabel HDMI yang rusak'],
        ];

        foreach ($rows as [$asset, $kind, $scheduled, $completed, $status, $technician, $notes]) {
            if (! $asset) {
                continue;
            }
            MaintenanceJob::query()->create([
                'asset_id' => $asset->id,
                'kind' => $kind,
                'scheduled_on' => today()->addDays($scheduled)->toDateString(),
                'completed_on' => $completed === null ? null : today()->addDays($completed)->toDateString(),
                'status' => $status,
                'technician' => $technician,
                'notes' => $notes,
            ]);
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\Loan;
use Illuminate\Database\Seeder;

class LoanSeeder extends Seeder
{
    public function run(): void
    {
        Loan::query()->delete();

        $assets = Asset::query()->whereIn('category', ['Laptop', 'Proyektor', 'Peripheral'])->orderBy('id')->get();
        if ($assets->count() < 6) {
            return;
        }

        $rows = [
            [$assets[0], 'Nadia Putri', 'Marketing', 'Presentasi klien di luar kantor', -10, 4, null, 'Dipinjam'],
            [$assets[1], 'Yoga Saputra', 'Sales', 'Kunjungan customer Bandung', -6, 1, null, 'Dipinjam'],
            [$assets[2], 'Rina Kusuma', 'HR', 'Training orientasi karyawan baru', -20, -2, null, 'Terlambat'],
            [$assets[3], 'Kevin Hartono', 'Marketing', 'Shooting konten internal', -30, -8, null, 'Terlambat'],
            [$assets[4], 'Dewi Lestari', 'IT', 'Perbaikan laptop user Finance', -18, -11, -12, 'Dikembalikan'],
            [$assets[5], 'Melati Anggraini', 'Sales', 'Demo produk ke prospek', -40, -33, -34, 'Dikembalikan'],
        ];

        foreach ($rows as [$asset, $borrower, $department, $purpose, $borrowed, $due, $returned, $status]) {
            Loan::query()->create([
                'asset_id' => $asset->id,
                'borrower' => $borrower,
                'department' => $department,
                'purpose' => $purpose,
                'borrowed_on' => today()->addDays($borrowed)->toDateString(),
                'due_on' => today()->addDays($due)->toDateString(),
                'returned_on' => $returned === null ? null : today()->addDays($returned)->toDateString(),
                'status' => $status,
            ]);
        }
    }
}

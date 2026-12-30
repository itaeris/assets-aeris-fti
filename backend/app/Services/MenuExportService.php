<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Handover;
use App\Models\Part;
use App\Models\PartInstallation;
use App\Models\Rental;
use App\Models\Repair;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Support\AssetCatalog;
use App\Support\InventoryCatalog;
use App\Support\MenuCatalog;
use Illuminate\Support\Collection;

class MenuExportService
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly OperationsService $operations,
        private readonly ExchangeRateService $exchangeRates,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array{filename: string, headers: list<string>, rows: list<list<mixed>>}
     */
    public function build(string $menu, array $filters): array
    {
        abort_unless(in_array($menu, MenuCatalog::keys(), true), 404, 'Menu export tidak dikenali.');

        return match ($menu) {
            'overview' => $this->overview(),
            'stock-laptop' => $this->stockLaptops($filters),
            'hardware-asset' => $this->hardwareAssets($filters),
            'laptop-pc', 'monitor', 'printer', 'network', 'server', 'ups', 'proyektor', 'peripheral' => $this->inventoryGroup($menu, $filters),
            'part-stock' => $this->parts($filters),
            'part-history' => $this->partHistory($filters),
            'subscriptions' => $this->subscriptions($filters),
            'repaired-assets' => $this->repairs('open'),
            'complete-repaired' => $this->repairs('completed'),
            'laptop-rental' => $this->rentals(),
            'handover-assets' => $this->handovers(),
            'trash-bin' => $this->trash(),
        };
    }

    /**
     * @return array{filename: string, headers: list<string>, rows: list<list<mixed>>}
     */
    private function overview(): array
    {
        $overview = $this->operations->overview();
        $rows = [
            ['Ringkasan', 'Dipakai karyawan', $overview['kpis']['in_use'], ''],
            ['Ringkasan', 'Stok inventaris', $overview['kpis']['stock'], ''],
            ['Ringkasan', 'Stok part', $overview['kpis']['part_stock'], ''],
            ['Ringkasan', 'Langganan software', $overview['kpis']['subscriptions'], ''],
            ['Ringkasan', 'Sedang diperbaiki', $overview['kpis']['repairs'], ''],
        ];

        foreach ($overview['devices_by_division'] as $item) {
            $rows[] = ['Perangkat per divisi', $item['name'], $item['count'], ''];
        }

        foreach ($overview['assets_by_category'] as $item) {
            $rows[] = ['Inventaris per kategori', $item['name'], $item['total'], $item['in_use'].' dipakai · '.$item['stock'].' stok'];
        }

        foreach ($overview['parts_by_category'] as $item) {
            $rows[] = ['Part per kategori', $item['name'], $item['quantity'], ''];
        }

        foreach ($overview['software_by_division'] as $item) {
            $rows[] = ['Software per divisi', $item['name'], $item['monthly'], 'Bulanan'];
            $rows[] = ['Software per divisi', $item['name'], $item['yearly'], 'Tahunan'];
        }

        foreach ($overview['reminders'] as $item) {
            $rows[] = ['Pengingat langganan', $item['subscription'] ?? 'Langganan', $item['days_before'], $item['due_on']];
        }

        return [
            'filename' => 'overview-dashboard',
            'headers' => ['Bagian', 'Nama', 'Nilai', 'Keterangan'],
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{filename: string, headers: list<string>, rows: list<list<mixed>>}
     */
    private function stockLaptops(array $filters): array
    {
        $filters['placement'] = 'stock';
        $filters['categories'] = ['Laptop', 'PC Desktop'];

        return $this->assets('stock-laptop', $this->inventory->query($filters)->get(), true);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{filename: string, headers: list<string>, rows: list<list<mixed>>}
     */
    private function inventoryGroup(string $group, array $filters): array
    {
        $filters['categories'] = InventoryCatalog::categoriesFor($group);
        unset($filters['category'], $filters['placement']);

        $assets = $this->inventory->query($filters)
            ->whereIn('placement', ['stock', 'assigned', 'repair'])
            ->get();

        return $this->assets($group, $assets, false);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{filename: string, headers: list<string>, rows: list<list<mixed>>}
     */
    private function hardwareAssets(array $filters): array
    {
        unset($filters['placement']);

        $assets = $this->inventory->query($filters)
            ->where(function ($query) {
                $query->where('placement', 'assigned')
                    ->orWhere(function ($query) {
                        $query->where('placement', 'repair')
                            ->whereNotNull('assigned_to')
                            ->where('assigned_to', '!=', '');
                    });
            })
            ->get();

        return $this->assets('hardware-asset', $assets, false);
    }

    /**
     * @param  Collection<int, Asset>  $assets
     * @return array{filename: string, headers: list<string>, rows: list<list<mixed>>}
     */
    private function assets(string $filename, Collection $assets, bool $stock): array
    {
        $headers = $stock
            ? ['Kode', 'Nama', 'Serial', 'Brand', 'Barcode', 'Kondisi', 'Lokasi', 'Tanggal beli', 'Kategori', 'Merek', 'Prosesor', 'RAM', 'Storage', 'GPU']
            : ['Kode', 'Nama', 'Pemegang', 'Divisi', 'Serial', 'Brand', 'Barcode', 'Kondisi', 'Lokasi', 'Kategori', 'Merek', 'Prosesor', 'RAM', 'Storage', 'GPU', 'Spesifikasi'];

        $rows = $assets->map(function (Asset $asset) use ($stock) {
            $company = AssetCatalog::companyName($asset->company);
            $processor = $asset->processor_type ?: $asset->processor;
            $gpu = $asset->gpu_type ?: $asset->gpu;

            if ($stock) {
                return [
                    $asset->code, $asset->name, $asset->serial, $company, $asset->barcode ?: $asset->code,
                    $asset->condition, $asset->location, $asset->purchase_date?->toDateString(),
                    $asset->category, $asset->brand, $processor, $asset->ram, $asset->storage, $gpu,
                ];
            }

            return [
                $asset->code, $asset->name, $asset->assigned_to, $asset->department, $asset->serial, $company,
                $asset->barcode ?: $asset->code, $asset->condition, $asset->location, $asset->category,
                $asset->brand, $processor, $asset->ram, $asset->storage, $gpu, $asset->specs,
            ];
        })->all();

        return ['filename' => $filename, 'headers' => $headers, 'rows' => $rows];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{filename: string, headers: list<string>, rows: list<list<mixed>>}
     */
    private function parts(array $filters): array
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $location = trim((string) ($filters['location'] ?? ''));
        $company = trim((string) ($filters['company'] ?? ''));

        $parts = Part::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('serial', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%")
                        ->orWhere('spec', 'like', "%{$search}%")
                        ->orWhere('assigned_to', 'like', "%{$search}%")
                        ->orWhere('company', 'like', "%{$search}%");
                });
            })
            ->when($location !== '', fn ($query) => $query->where('location', $location))
            ->when($company !== '', fn ($query) => $query->where('company', $company))
            ->orderBy('name')
            ->get();

        return [
            'filename' => 'part-stock',
            'headers' => ['Kode', 'Nama', 'Serial', 'Barcode', 'Brand', 'Kategori', 'Spesifikasi', 'Jumlah', 'Lokasi', 'Pengguna', 'Tanggal beli', 'Catatan'],
            'rows' => $parts->map(fn (Part $part) => [
                $part->code, $part->name, $part->serial, $part->barcode, AssetCatalog::companyName($part->company),
                $part->category, $part->spec, $part->quantity, $part->location, $part->assigned_to,
                $part->purchase_date?->toDateString(), $part->notes,
            ])->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{filename: string, headers: list<string>, rows: list<list<mixed>>}
     */
    private function partHistory(array $filters): array
    {
        $search = trim((string) ($filters['search'] ?? ''));

        $rows = PartInstallation::query()
            ->with(['part:id,code,name,category', 'asset:id,code,name,assigned_to,category'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('installed_by', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%")
                        ->orWhereHas('part', fn ($query) => $query->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('asset', fn ($query) => $query->where('name', 'like', "%{$search}%")->orWhere('assigned_to', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('installed_on')
            ->orderByDesc('id')
            ->get();

        return [
            'filename' => 'part-history',
            'headers' => ['Part', 'Kode part', 'Jumlah', 'Perangkat', 'Kode perangkat', 'Pemegang', 'Tanggal', 'Oleh', 'Catatan'],
            'rows' => $rows->map(fn (PartInstallation $row) => [
                $row->part?->name, $row->part?->code, $row->quantity, $row->asset?->name, $row->asset?->code,
                $row->asset?->assigned_to, $row->installed_on?->toDateString(), $row->installed_by, $row->notes,
            ])->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{filename: string, headers: list<string>, rows: list<list<mixed>>}
     */
    private function subscriptions(array $filters): array
    {
        $view = (string) ($filters['view'] ?? 'monthly');
        $rate = $this->usdRate();

        if ($view === 'history') {
            $payments = SubscriptionPayment::query()
                ->with('subscription:id,name,status,vendor,currency')
                ->orderByDesc('paid_on')
                ->get();

            return [
                'filename' => 'subscription-history',
                'headers' => ['Langganan', 'Vendor', 'Tanggal bayar', 'Jumlah', 'Mata uang', 'Metode'],
                'rows' => $payments->map(fn (SubscriptionPayment $payment) => [
                    $payment->subscription?->name, $payment->subscription?->vendor, $payment->paid_on?->toDateString(),
                    (float) $payment->amount, $payment->currency ?: $payment->subscription?->currency, $payment->payment_method,
                ])->all(),
            ];
        }

        if ($view === 'payments') {
            $paid = SubscriptionPayment::query()
                ->with('subscription:id,name,status,vendor,currency')
                ->whereYear('paid_on', today()->year)
                ->orderByDesc('paid_on')
                ->get();

            return [
                'filename' => 'subscription-payments',
                'headers' => ['Langganan', 'Tanggal bayar', 'Jumlah', 'Mata uang'],
                'rows' => $paid->map(fn (SubscriptionPayment $payment) => [
                    $payment->subscription?->name, $payment->paid_on?->toDateString(),
                    (float) $payment->amount, $payment->currency ?: $payment->subscription?->currency,
                ])->all(),
            ];
        }

        $subscriptions = Subscription::query()->with('payments')->orderBy('next_due_on')->get();

        if ($view === 'renewal') {
            $subscriptions = $subscriptions->filter(
                fn (Subscription $row) => $row->status !== 'discontinued' && $row->next_due_on && $row->next_due_on->lte(today()->addDays(30))
            );
        }

        if ($view === 'discontinued') {
            $subscriptions = $subscriptions->where('status', 'discontinued');
        }

        return [
            'filename' => 'subscriptions',
            'headers' => ['Nama', 'Vendor', 'Divisi', 'Siklus', 'Mata uang', 'Biaya', 'Biaya bulanan IDR', 'Biaya tahunan IDR', 'Mulai', 'Jatuh tempo', 'Metode', 'Status', 'Website', 'Catatan'],
            'rows' => $subscriptions->map(fn (Subscription $row) => [
                $row->name, $row->vendor, $row->department, $row->billing_cycle, $row->currency ?? 'IDR',
                (float) $row->trackedAmount(), $row->monthlyCostInIdr($rate), $row->yearlyCostInIdr($rate),
                $row->started_on?->toDateString(), $row->next_due_on?->toDateString(), $row->payment_method,
                $row->status, $row->website_url, $row->notes,
            ])->values()->all(),
        ];
    }

    /**
     * @return array{filename: string, headers: list<string>, rows: list<list<mixed>>}
     */
    private function repairs(string $scope): array
    {
        $repairs = Repair::query()
            ->with('asset:id,code,name,category,assigned_to,warranty_end,barcode')
            ->when($scope === 'completed', fn ($query) => $query->where('status', 'completed'))
            ->when($scope === 'open', fn ($query) => $query->where('status', '!=', 'completed'))
            ->orderByDesc($scope === 'completed' ? 'completed_on' : 'started_on')
            ->orderByDesc('id')
            ->get();

        if ($scope === 'completed') {
            return [
                'filename' => 'complete-repaired',
                'headers' => ['Perangkat', 'Kode', 'Vendor', 'Mulai', 'Selesai', 'Dibayar', 'Biaya', 'Garansi', 'Catatan'],
                'rows' => $repairs->map(fn (Repair $repair) => [
                    $repair->asset?->name, $repair->asset?->code, $repair->vendor, $repair->started_on?->toDateString(),
                    $repair->completed_on?->toDateString(), $repair->paid_on?->toDateString(), $repair->cost,
                    $repair->warranty_covered ? 'Masih garansi' : 'Tidak', $repair->notes,
                ])->all(),
            ];
        }

        return [
            'filename' => 'repaired-assets',
            'headers' => ['Perangkat', 'Kode', 'Pemegang', 'Status', 'Vendor', 'Mulai', 'Perkiraan selesai', 'Garansi', 'Biaya', 'Catatan'],
            'rows' => $repairs->map(fn (Repair $repair) => [
                $repair->asset?->name, $repair->asset?->code, $repair->asset?->assigned_to, $this->repairStatus($repair->status),
                $repair->vendor, $repair->started_on?->toDateString(), $repair->estimated_done_on?->toDateString(),
                $repair->warranty_covered ? 'Masih garansi' : 'Tidak', $repair->cost, $repair->notes,
            ])->all(),
        ];
    }

    /**
     * @return array{filename: string, headers: list<string>, rows: list<list<mixed>>}
     */
    private function rentals(): array
    {
        $rentals = Rental::query()
            ->with('asset:id,code,name,category,condition,barcode')
            ->orderByDesc('rented_on')
            ->get();

        return [
            'filename' => 'laptop-rental',
            'headers' => ['Laptop', 'Kode', 'Peminjam', 'Divisi', 'Dipinjam', 'Jatuh tempo', 'Dikembalikan', 'Status', 'Kondisi keluar', 'Kondisi masuk', 'Catatan'],
            'rows' => $rentals->map(fn (Rental $rental) => [
                $rental->asset?->name, $rental->asset?->code, $rental->borrower, $rental->department,
                $rental->rented_on?->toDateString(), $rental->due_on?->toDateString(), $rental->returned_on?->toDateString(),
                $rental->status === 'returned' ? 'Dikembalikan' : 'Dipinjam', $rental->condition_out, $rental->condition_in, $rental->notes,
            ])->all(),
        ];
    }

    /**
     * @return array{filename: string, headers: list<string>, rows: list<list<mixed>>}
     */
    private function handovers(): array
    {
        $handovers = Handover::query()->with('asset:id,code,name,category,barcode')->orderByDesc('received_on')->get();

        return [
            'filename' => 'handover-assets',
            'headers' => ['Perangkat', 'Kode', 'Karyawan', 'Divisi', 'Alasan', 'Diterima', 'Kembali ke stok', 'Akun dinonaktifkan', 'Catatan'],
            'rows' => $handovers->map(fn (Handover $handover) => [
                $handover->asset?->name, $handover->asset?->code, $handover->employee_name, $handover->department,
                $handover->reason, $handover->received_on?->toDateString(),
                $handover->returned_to_stock ? 'Ya' : 'Tidak', $handover->account_deactivated ? 'Ya' : 'Tidak', $handover->notes,
            ])->all(),
        ];
    }

    /**
     * @return array{filename: string, headers: list<string>, rows: list<list<mixed>>}
     */
    private function trash(): array
    {
        $items = $this->operations->trash();

        return [
            'filename' => 'trash-bin',
            'headers' => ['Jenis', 'Nama', 'Dihapus', 'Kedaluwarsa'],
            'rows' => collect($items)->map(fn (array $item) => [
                $item['type'], $item['label'], $item['deleted_at'], $item['expires_at'],
            ])->all(),
        ];
    }

    private function repairStatus(?string $status): string
    {
        if ($status === 'completed') {
            return 'Selesai';
        }

        if ($status === 'unrepairable' || $status === 'Tidak bisa diperbaiki') {
            return 'Tidak bisa diperbaiki';
        }

        if (! $status || $status === 'in_progress') {
            return 'Dalam proses';
        }

        return $status;
    }

    private function usdRate(): float
    {
        try {
            return (float) $this->exchangeRates->usdToIdr()['rate'];
        } catch (\Throwable) {
            return 0.0;
        }
    }
}

<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Employee;
use App\Models\Handover;
use App\Models\Part;
use App\Models\PartInstallation;
use App\Models\Rental;
use App\Models\Repair;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionReminder;
use App\Support\AppSettings;
use App\Support\InventoryCatalog;
use App\Support\OperationsCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class OperationsService
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly ExchangeRateService $exchangeRates,
    ) {}

    public function overview(): array
    {
        $this->inventory->flush();
        $this->sendDueReminders();
        $this->purgeExpiredTrash();

        $inUse = Asset::query()->where('placement', 'assigned')->count();
        $stock = Asset::query()->where('placement', 'stock')->count();
        $partStock = (int) Part::query()->sum('quantity');
        $subscriptions = Subscription::query()->where('status', '!=', 'discontinued')->count();
        $repairs = Repair::query()->where('status', '!=', 'completed')->count();

        $partsByCategory = Part::query()
            ->selectRaw('category, sum(quantity) as total')
            ->groupBy('category')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => ['name' => $row->category, 'quantity' => (int) $row->total])
            ->all();

        $devicesByDivision = Asset::query()
            ->selectRaw('department, count(*) as total')
            ->whereIn('placement', ['assigned', 'rented'])
            ->groupBy('department')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => ['name' => $row->department, 'count' => (int) $row->total])
            ->all();

        $assetsByCategory = $this->assetsByCategory();

        $rate = $this->usdRate();
        $softwareByDivision = Subscription::query()
            ->with('payments')
            ->where('status', '!=', 'discontinued')
            ->get()
            ->groupBy('department')
            ->map(fn ($rows, $department) => [
                'name' => $department,
                'monthly' => $rows->sum(fn (Subscription $subscription) => $subscription->monthlyCostInIdr($rate)),
                'yearly' => $rows->sum(fn (Subscription $subscription) => $subscription->yearlyCostInIdr($rate)),
            ])
            ->sortByDesc('yearly')
            ->values()
            ->all();

        return [
            'kpis' => [
                'in_use' => $inUse,
                'stock' => $stock,
                'part_stock' => $partStock,
                'subscriptions' => $subscriptions,
                'repairs' => $repairs,
            ],
            'devices_by_division' => $devicesByDivision,
            'assets_by_category' => $assetsByCategory,
            'parts_by_category' => $partsByCategory,
            'software_by_division' => $softwareByDivision,
            'reminders' => SubscriptionReminder::query()
                ->with('subscription:id,name,next_due_on,status,decision')
                ->latest('sent_at')
                ->limit(8)
                ->get()
                ->map(fn (SubscriptionReminder $reminder) => [
                    'id' => $reminder->id,
                    'days_before' => $reminder->days_before,
                    'due_on' => $reminder->due_on?->toDateString(),
                    'subscription' => $reminder->subscription?->name,
                ])
                ->all(),
        ];
    }

    /**
     * @return list<array{key: string, name: string, total: int, in_use: int, stock: int}>
     */
    private function assetsByCategory(): array
    {
        $rows = Asset::query()
            ->selectRaw('category, placement, count(*) as total')
            ->whereIn('placement', ['stock', 'assigned', 'repair', 'rented'])
            ->groupBy('category', 'placement')
            ->get();

        return collect(InventoryCatalog::GROUPS)
            ->map(function (array $group, string $key) use ($rows) {
                $matched = $rows->filter(fn ($row) => in_array($row->category, $group['categories'], true));

                return [
                    'key' => $key,
                    'name' => $group['label'],
                    'total' => (int) $matched->sum('total'),
                    'in_use' => (int) $matched->whereIn('placement', ['assigned', 'rented'])->sum('total'),
                    'stock' => (int) $matched->where('placement', 'stock')->sum('total'),
                ];
            })
            ->values()
            ->all();
    }

    private function usdRate(): float
    {
        if (! Subscription::query()->where('currency', 'USD')->exists()) {
            return 0.0;
        }

        try {
            return $this->exchangeRates->usdToIdr()['rate'];
        } catch (\Throwable) {
            return 0.0;
        }
    }

    public function findOrCreateEmployee(string $name, string $department): Employee
    {
        return Employee::query()->firstOrCreate(
            ['name' => $name, 'department' => $department],
            ['is_active' => true],
        );
    }

    public function assignHardware(Asset $asset, array $data): Asset
    {
        return DB::transaction(function () use ($asset, $data) {
            $employee = $this->findOrCreateEmployee($data['assigned_to'], $data['department']);
            $previousAssignee = $asset->assigned_to;

            $inRepair = $asset->placement === 'repair';

            $asset->update([
                'assigned_to' => $employee->name,
                'employee_id' => $employee->id,
                'department' => $data['department'],
                'location' => $data['location'] ?? $asset->location,
                'status' => $inRepair ? $asset->status : 'Dipakai',
                'placement' => $inRepair ? 'repair' : 'assigned',
                'condition' => $data['condition'] ?? $asset->condition,
                'processor' => $data['processor'] ?? $asset->processor,
                'processor_type' => $data['processor_type'] ?? $asset->processor_type,
                'ram' => $data['ram'] ?? $asset->ram,
                'storage' => $data['storage'] ?? $asset->storage,
                'gpu' => $data['gpu'] ?? $asset->gpu,
                'gpu_type' => $data['gpu_type'] ?? $asset->gpu_type,
                'specs' => Asset::specSummary($data, $asset->specs),
                'barcode' => $data['barcode'] ?? $asset->barcode ?? $asset->code,
            ]);

            if ($previousAssignee !== $employee->name) {
                $this->record($asset, 'assign', "Diserahkan ke {$employee->name} ({$employee->department})");
            } else {
                $this->record($asset, 'edit', 'Data aset diperbarui');
            }
            app(MediaStorage::class)->syncAssetMenu($asset->load('images'));
            $this->inventory->flush();

            return $asset->fresh();
        });
    }

    public function updateBarcode(Asset $asset, string $barcode): Asset
    {
        $asset->update(['barcode' => $barcode]);
        $this->record($asset, 'edit', "Barcode diperbarui menjadi {$barcode}");
        $this->inventory->flush();

        return $asset->fresh();
    }

    public function installPart(array $data): PartInstallation
    {
        return DB::transaction(function () use ($data) {
            $part = null;
            $quantity = (int) $data['quantity'];

            if (! empty($data['part_id'])) {
                $part = Part::query()->lockForUpdate()->findOrFail($data['part_id']);

                if ($part->quantity < $quantity) {
                    throw ValidationException::withMessages([
                        'quantity' => 'Stok part tidak mencukupi.',
                    ]);
                }

                $part->decrement('quantity', $quantity);
            }

            $installation = PartInstallation::query()->create($data);
            $asset = Asset::query()->find($data['asset_id']);
            if ($asset) {
                $this->record($asset, 'edit', $part ? "Part {$part->name} dipasang" : 'Pemasangan dicatat');
            }

            $this->inventory->flush();

            return $installation->load(['part', 'asset']);
        });
    }

    public function deleteInstallation(PartInstallation $installation): void
    {
        DB::transaction(function () use ($installation) {
            $part = Part::withTrashed()->lockForUpdate()->find($installation->part_id);
            if ($part) {
                $part->increment('quantity', $installation->quantity);
            }

            $installation->delete();
            $this->inventory->flush();
        });
    }

    public function startRepair(array $data): Repair
    {
        return DB::transaction(function () use ($data) {
            $asset = Asset::query()->lockForUpdate()->findOrFail($data['asset_id']);

            if (in_array($asset->placement, ['repair'], true)) {
                throw ValidationException::withMessages([
                    'asset_id' => 'Perangkat ini sudah dalam perbaikan.',
                ]);
            }

            $warranty = $asset->isUnderWarranty();

            $repair = Repair::query()->create([
                ...$data,
                'warranty_covered' => $warranty,
                'cost' => $warranty ? 0 : (int) ($data['cost'] ?? 0),
                'status' => filled($data['status'] ?? null) ? $data['status'] : 'in_progress',
                'previous_placement' => $asset->placement,
                'previous_status' => $asset->status,
            ]);

            $asset->update([
                'placement' => 'repair',
                'status' => OperationsCatalog::isUnrepairableStatus($data['status'] ?? null) ? 'Rusak' : 'Perbaikan',
            ]);

            $this->record($asset, 'repair', "Dikirim ke {$repair->vendor} untuk perbaikan");
            $this->inventory->flush();

            return $repair->load('asset');
        });
    }

    public function completeRepair(Repair $repair, array $data): Repair
    {
        return DB::transaction(function () use ($repair, $data) {
            $asset = Asset::query()->lockForUpdate()->findOrFail($repair->asset_id);
            $cost = $repair->warranty_covered ? 0 : (int) ($data['cost'] ?? $repair->cost);

            $repair->update([
                'status' => 'completed',
                'completed_on' => $data['completed_on'],
                'paid_on' => $data['paid_on'] ?? null,
                'cost' => $cost,
                'notes' => $data['notes'] ?? $repair->notes,
            ]);

            $placement = $repair->previous_placement === 'assigned' ? 'assigned' : 'stock';
            $asset->update([
                'placement' => $placement,
                'status' => $placement === 'assigned' ? 'Dipakai' : 'Tersedia',
                'condition' => $data['condition'] ?? $asset->condition,
                'last_maintenance' => $data['completed_on'],
            ]);

            $this->record($asset, 'maintenance', 'Perbaikan selesai');
            $this->inventory->flush();

            return $repair->fresh('asset');
        });
    }

    public function startRental(array $data): Rental
    {
        return DB::transaction(function () use ($data) {
            $asset = Asset::query()->lockForUpdate()->findOrFail($data['asset_id']);

            if ($asset->placement !== 'stock' || ! in_array($asset->category, ['Laptop', 'PC Desktop'], true)) {
                throw ValidationException::withMessages([
                    'asset_id' => 'Laptop ini tidak tersedia di Stock Laptop.',
                ]);
            }

            $employee = $this->findOrCreateEmployee($data['borrower'], $data['department']);

            $rental = Rental::query()->create([
                ...$data,
                'employee_id' => $employee->id,
                'condition_out' => $asset->condition,
                'status' => 'active',
            ]);

            $asset->update([
                'placement' => 'rented',
                'status' => 'Dipakai',
                'assigned_to' => $employee->name,
                'employee_id' => $employee->id,
                'department' => $employee->department,
            ]);

            $this->record($asset, 'assign', "Dipinjam sementara oleh {$employee->name}");
            $this->inventory->flush();

            return $rental->load('asset');
        });
    }

    public function returnRental(Rental $rental, array $data): Rental
    {
        return DB::transaction(function () use ($rental, $data) {
            $asset = Asset::query()->lockForUpdate()->findOrFail($rental->asset_id);

            $rental->update([
                'returned_on' => $data['returned_on'],
                'condition_in' => $data['condition_in'],
                'notes' => $data['notes'] ?? $rental->notes,
                'status' => 'returned',
            ]);

            $asset->update([
                'placement' => 'stock',
                'status' => 'Tersedia',
                'condition' => $data['condition_in'],
                'assigned_to' => null,
                'employee_id' => null,
                'location' => 'Warehouse',
            ]);

            $this->record($asset, 'return', 'Dikembalikan ke Stock Laptop');
            $this->inventory->flush();

            return $rental->fresh('asset');
        });
    }

    public function receiveHandover(array $data): Handover
    {
        return DB::transaction(function () use ($data) {
            $asset = Asset::query()->lockForUpdate()->findOrFail($data['asset_id']);
            $employee = $asset->employee ?? $this->findOrCreateEmployee($data['employee_name'], $data['department']);

            $reason = trim((string) $data['reason']);
            if (strcasecmp($reason, 'resign') === 0) {
                $reason = 'resign';
            } elseif (in_array(strtolower($reason), ['other', 'lainnya'], true)) {
                $reason = 'other';
            }

            $handover = Handover::query()->create([
                ...$data,
                'reason' => $reason,
                'employee_id' => $employee->id,
                'account_deactivated' => false,
                'returned_to_stock' => false,
            ]);

            $asset->update([
                'placement' => 'handover',
                'status' => 'Tersedia',
                'assigned_to' => null,
                'employee_id' => null,
            ]);

            $this->record($asset, 'return', "Diterima dari {$data['employee_name']}");

            if ($reason === 'resign') {
                $this->deactivateEmployee($employee, $handover);
            }

            $this->inventory->flush();

            return $handover->fresh('asset');
        });
    }

    public function returnHandoverToStock(Handover $handover): Handover
    {
        return DB::transaction(function () use ($handover) {
            $asset = Asset::query()->lockForUpdate()->findOrFail($handover->asset_id);

            $asset->update([
                'placement' => 'stock',
                'status' => 'Tersedia',
                'assigned_to' => null,
                'employee_id' => null,
                'location' => 'Warehouse',
            ]);

            $handover->update(['returned_to_stock' => true]);
            $this->record($asset, 'return', 'Dimasukkan kembali ke Stock Laptop');
            $this->inventory->flush();

            return $handover->fresh('asset');
        });
    }

    public function recordInitialPayment(Subscription $subscription): SubscriptionPayment
    {
        return $subscription->payments()->create([
            'paid_on' => $subscription->started_on,
            'amount' => $subscription->amount,
            'currency' => $subscription->currency ?? 'IDR',
            'payment_method' => $subscription->payment_method,
            'period_start' => $subscription->started_on,
            'period_end' => $subscription->next_due_on,
            'notes' => 'Pembayaran otomatis saat langganan dibuat',
        ]);
    }

    public function recordPayment(Subscription $subscription, array $data): SubscriptionPayment
    {
        unset($data['invoice']);

        $payment = $subscription->payments()->create([
            ...$data,
            'currency' => $data['currency'] ?? $subscription->currency ?? 'IDR',
            'payment_method' => $data['payment_method'] ?? $subscription->payment_method,
        ]);

        if ($subscription->status !== 'discontinued') {
            $next = $subscription->billing_cycle === 'yearly'
                ? $subscription->next_due_on->copy()->addYear()
                : $subscription->next_due_on->copy()->addMonth();
            $subscription->update([
                'next_due_on' => $next->toDateString(),
                'decision' => 'renew',
                'amount' => $subscription->isVariable() ? $payment->amount : $subscription->amount,
                'currency' => $subscription->isVariable() ? ($payment->currency ?? $subscription->currency) : $subscription->currency,
            ]);
        }

        $this->inventory->flush();

        return $payment;
    }

    public function decideSubscription(Subscription $subscription, string $decision): Subscription
    {
        $subscription->update([
            'decision' => $decision,
            'status' => $decision === 'stop' ? 'pending_stop' : 'active',
        ]);

        $this->inventory->flush();

        return $subscription->fresh();
    }

    public function discontinueSubscription(Subscription $subscription): Subscription
    {
        $subscription->update([
            'status' => 'discontinued',
            'decision' => 'stop',
        ]);

        $this->inventory->flush();

        return $subscription->fresh();
    }

    public function reactivateSubscription(Subscription $subscription): Subscription
    {
        $subscription->update([
            'status' => 'active',
            'decision' => 'renew',
        ]);

        $this->inventory->flush();

        return $subscription->fresh();
    }

    public function sendDueReminders(): int
    {
        $sent = 0;

        Subscription::query()
            ->where('status', '!=', 'discontinued')
            ->whereNotNull('next_due_on')
            ->each(function (Subscription $subscription) use (&$sent) {
                $days = (int) today()->diffInDays($subscription->next_due_on, false);
                $needed = [];
                $windows = AppSettings::get('subscription_reminder_days', [30, 14, 7]);
                $windows = is_array($windows) ? array_values($windows) : [30, 14, 7];
                $firstWindow = (int) ($windows[0] ?? 30);

                if ($days <= $firstWindow && $days >= 0) {
                    $needed[] = $firstWindow;
                }

                if ($subscription->decision === 'stop' || $subscription->status === 'pending_stop') {
                    foreach (array_slice($windows, 1) as $window) {
                        $window = (int) $window;
                        if ($days <= $window && $days >= 0) {
                            $needed[] = $window;
                        }
                    }
                }

                foreach ($needed as $daysBefore) {
                    $reminder = SubscriptionReminder::query()->firstOrCreate(
                        [
                            'subscription_id' => $subscription->id,
                            'days_before' => $daysBefore,
                            'due_on' => $subscription->next_due_on->toDateString(),
                        ],
                        ['sent_at' => now()],
                    );

                    if ($reminder->wasRecentlyCreated) {
                        $sent++;
                        Log::info('Pengingat langganan', [
                            'subscription' => $subscription->name,
                            'days_before' => $daysBefore,
                            'due_on' => $subscription->next_due_on->toDateString(),
                        ]);
                    }
                }
            });

        return $sent;
    }

    public function trash(): array
    {
        $this->purgeExpiredTrash();
        $cutoff = now()->subDays(30);

        $items = collect()
            ->merge($this->trashedRows(Asset::class, 'hardware', fn (Asset $asset) => $asset->name.' · '.$asset->code, $cutoff))
            ->merge($this->trashedRows(Part::class, 'part', fn (Part $part) => $part->name.' · '.$part->code, $cutoff))
            ->merge($this->trashedRows(PartInstallation::class, 'part_history', fn (PartInstallation $row) => $this->trashLabel('part_history', $row), $cutoff))
            ->merge($this->trashedRows(Subscription::class, 'subscription', fn (Subscription $row) => $row->name, $cutoff))
            ->merge($this->trashedRows(Repair::class, 'repair', fn (Repair $row) => $this->trashLabel('repair', $row), $cutoff))
            ->merge($this->trashedRows(Handover::class, 'handover', fn (Handover $row) => $this->trashLabel('handover', $row), $cutoff))
            ->merge($this->trashedRows(Rental::class, 'rental', fn (Rental $row) => $this->trashLabel('rental', $row), $cutoff));

        return $items->sortByDesc('deleted_at')->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function trashItem(string $type, int $id): array
    {
        $this->purgeExpiredTrash();
        $cutoff = now()->subDays(30);
        $model = $this->trashModel($type)::onlyTrashed()
            ->where('deleted_at', '>=', $cutoff)
            ->findOrFail($id);

        if ($model instanceof Asset || $model instanceof Part) {
            $model->load('images');
        } elseif ($model instanceof Repair || $model instanceof Handover || $model instanceof Rental) {
            $model->load(['asset.images']);
        } elseif ($model instanceof PartInstallation) {
            $model->load(['part.images', 'asset.images']);
        }

        return [
            'id' => $model->id,
            'type' => $type,
            'label' => $this->trashLabel($type, $model),
            'deleted_at' => $model->deleted_at?->toIso8601String(),
            'expires_at' => $model->deleted_at?->copy()->addDays(30)->toDateString(),
            'images' => $this->trashImages($model),
            'image_kind' => $model instanceof Part || ($model instanceof PartInstallation && $model->part) ? 'parts' : 'assets',
            'image_owner_id' => $model instanceof Part
                ? $model->id
                : ($model instanceof PartInstallation ? ($model->part?->id ?? $model->asset?->id) : ($model instanceof Asset ? $model->id : $model->asset?->id)),
            'fields' => $this->trashFields($model),
        ];
    }

    public function restoreTrash(string $type, int $id, bool $flush = true): void
    {
        $model = $this->trashModel($type)::onlyTrashed()->findOrFail($id);
        $model->restore();

        if ($model instanceof PartInstallation) {
            $part = Part::withTrashed()->find($model->part_id);
            if ($part) {
                $part->decrement('quantity', min($part->quantity, $model->quantity));
            }
        }

        if ($flush) {
            $this->inventory->flush();
        }
    }

    /**
     * @param  list<array{type: string, id: int}>  $items
     */
    public function restoreTrashMany(array $items): int
    {
        $restored = 0;

        foreach ($items as $item) {
            $this->restoreTrash($item['type'], (int) $item['id'], false);
            $restored++;
        }

        $this->inventory->flush();

        return $restored;
    }

    /**
     * @param  list<array{type: string, id: int}>  $items
     */
    public function forceDeleteTrashItems(array $items): int
    {
        return $this->forceDeleteTrash(null, $items);
    }

    public function emptyTrash(): int
    {
        return $this->forceDeleteTrash();
    }

    public function purgeExpiredTrash(): int
    {
        return $this->forceDeleteTrash(now()->subDays(30));
    }

    /**
     * @param  list<array{type: string, id: int}>|null  $selected
     */
    private function forceDeleteTrash(?\DateTimeInterface $cutoff = null, ?array $selected = null): int
    {
        return DB::transaction(function () use ($cutoff, $selected) {
            $media = app(MediaStorage::class);
            $selectedIds = $this->selectedTrashIds($selected);
            $assets = Asset::onlyTrashed()
                ->when($cutoff, fn ($query) => $query->where('deleted_at', '<', $cutoff))
                ->when($selected !== null, fn ($query) => $query->whereIn('id', $selectedIds['assets']))
                ->with('images')
                ->get();
            $parts = Part::onlyTrashed()
                ->when($cutoff, fn ($query) => $query->where('deleted_at', '<', $cutoff))
                ->when($selected !== null, fn ($query) => $query->whereIn('id', $selectedIds['parts']))
                ->with('images')
                ->get();
            $subscriptions = Subscription::onlyTrashed()
                ->when($cutoff, fn ($query) => $query->where('deleted_at', '<', $cutoff))
                ->when($selected !== null, fn ($query) => $query->whereIn('id', $selectedIds['subscriptions']))
                ->with('payments')
                ->get();

            $assetIds = $assets->pluck('id');
            $partIds = $parts->pluck('id');
            $purged = 0;

            foreach ($assets as $asset) {
                foreach ($asset->images as $image) {
                    $media->deleteAssetImage($image);
                }
            }

            foreach ($parts as $part) {
                foreach ($part->images as $image) {
                    $media->deletePartImage($image);
                }
            }

            foreach ($subscriptions as $subscription) {
                foreach ($subscription->payments as $payment) {
                    $media->deleteInvoice($payment);
                }
            }

            $purged += PartInstallation::withTrashed()
                ->where(function ($query) use ($assetIds, $partIds, $cutoff, $selected, $selectedIds) {
                    $query->whereIn('asset_id', $assetIds)
                        ->orWhereIn('part_id', $partIds)
                        ->orWhere(function ($query) use ($cutoff, $selected, $selectedIds) {
                            $query->whereNotNull('deleted_at')
                                ->when($cutoff, fn ($query) => $query->where('deleted_at', '<', $cutoff))
                                ->when($selected !== null, fn ($query) => $query->whereIn('id', $selectedIds['part_history']));
                        });
                })
                ->forceDelete();

            foreach ([Repair::class => 'repair', Handover::class => 'handover', Rental::class => 'rental'] as $class => $type) {
                $purged += $class::withTrashed()
                    ->where(function ($query) use ($assetIds, $cutoff, $selected, $selectedIds, $type) {
                        $query->whereIn('asset_id', $assetIds)
                            ->orWhere(function ($query) use ($cutoff, $selected, $selectedIds, $type) {
                                $query->whereNotNull('deleted_at')
                                    ->when($cutoff, fn ($query) => $query->where('deleted_at', '<', $cutoff))
                                    ->when($selected !== null, fn ($query) => $query->whereIn('id', $selectedIds[$type]));
                            });
                    })
                    ->forceDelete();
            }

            $purged += Asset::onlyTrashed()
                ->when($cutoff, fn ($query) => $query->where('deleted_at', '<', $cutoff))
                ->when($selected !== null, fn ($query) => $query->whereIn('id', $selectedIds['assets']))
                ->forceDelete();
            $purged += Part::onlyTrashed()
                ->when($cutoff, fn ($query) => $query->where('deleted_at', '<', $cutoff))
                ->when($selected !== null, fn ($query) => $query->whereIn('id', $selectedIds['parts']))
                ->forceDelete();
            $purged += Subscription::onlyTrashed()
                ->when($cutoff, fn ($query) => $query->where('deleted_at', '<', $cutoff))
                ->when($selected !== null, fn ($query) => $query->whereIn('id', $selectedIds['subscriptions']))
                ->forceDelete();

            $this->inventory->flush();

            return $purged;
        });
    }

    public function nextPartCode(): string
    {
        $last = Part::withTrashed()->orderByDesc('id')->value('code');
        $number = $last ? ((int) substr($last, 4)) + 1 : 1;

        return sprintf('PRT-%04d', $number);
    }

    private function deactivateEmployee(Employee $employee, Handover $handover): void
    {
        $employee->update([
            'is_active' => false,
            'deactivated_at' => now(),
        ]);

        $handover->update(['account_deactivated' => true]);

        Asset::query()
            ->where('employee_id', $employee->id)
            ->where('id', '!=', $handover->asset_id)
            ->each(function (Asset $asset) use ($employee) {
                Handover::query()->create([
                    'asset_id' => $asset->id,
                    'employee_id' => $employee->id,
                    'employee_name' => $employee->name,
                    'department' => $employee->department,
                    'reason' => 'resign',
                    'received_on' => today()->toDateString(),
                    'notes' => 'Dikembalikan otomatis karena resign',
                    'account_deactivated' => true,
                    'returned_to_stock' => false,
                ]);

                $asset->update([
                    'placement' => 'handover',
                    'status' => 'Tersedia',
                    'assigned_to' => null,
                    'employee_id' => null,
                ]);
            });
    }

    private function record(Asset $asset, string $type, string $text): void
    {
        $asset->activities()->create([
            'type' => $type,
            'text' => $text,
            'occurred_on' => today()->toDateString(),
        ]);
    }

    /**
     * @param  class-string  $class
     * @return list<array<string, mixed>>
     */
    private function trashedRows(string $class, string $type, callable $label, $cutoff): array
    {
        $query = $class::onlyTrashed()
            ->where('deleted_at', '>=', $cutoff)
            ->latest('deleted_at');

        if (in_array($class, [Asset::class, Part::class], true)) {
            $query->with('images');
        } elseif (in_array($class, [Repair::class, Handover::class, Rental::class], true)) {
            $query->with(['asset.images']);
        } elseif ($class === PartInstallation::class) {
            $query->with(['part.images', 'asset.images']);
        }

        return $query
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'type' => $type,
                'label' => $label($row),
                'deleted_at' => $row->deleted_at?->toIso8601String(),
                'expires_at' => $row->deleted_at?->copy()->addDays(30)->toDateString(),
                'images' => $this->trashImages($row),
            ])
            ->all();
    }

    /**
     * @return list<array{id: int, name: string, url: string}>
     */
    private function trashImages(mixed $row): array
    {
        if ($row instanceof Asset) {
            return $this->assetImagePayload($row);
        }

        if ($row instanceof Part) {
            return $this->partImagePayload($row);
        }

        if ($row instanceof PartInstallation) {
            if ($row->part) {
                return $this->partImagePayload($row->part);
            }

            return $row->asset ? $this->assetImagePayload($row->asset) : [];
        }

        return $row->asset instanceof Asset ? $this->assetImagePayload($row->asset) : [];
    }

    /**
     * @return list<array{id: int, name: string, url: string}>
     */
    private function assetImagePayload(Asset $asset): array
    {
        return $asset->images->map(fn ($image) => [
            'id' => $image->id,
            'name' => $image->original_name,
            'url' => '/assets/'.$asset->id.'/images/'.$image->id,
        ])->values()->all();
    }

    /**
     * @return list<array{id: int, name: string, url: string}>
     */
    private function partImagePayload(Part $part): array
    {
        return $part->images->map(fn ($image) => [
            'id' => $image->id,
            'name' => $image->original_name,
            'url' => '/parts/'.$part->id.'/images/'.$image->id,
        ])->values()->all();
    }

    /**
     * @return class-string
     */
    private function trashLabel(string $type, mixed $row): string
    {
        return match ($type) {
            'hardware', 'stock' => $row->name.' · '.$row->code,
            'part' => $row->name.' · '.$row->code,
            'part_history' => ($row->part?->name ?: 'Part tidak tercatat').' dipasang di '.($row->asset?->name ?: 'perangkat tidak tercatat'),
            'subscription' => $row->name,
            'repair' => ($row->asset?->name ?: 'Perangkat').' · '.($row->vendor ?: 'Perbaikan'),
            'handover' => $row->employee_name.($row->asset?->name ? ' · '.$row->asset->name : ''),
            'rental' => $row->borrower.($row->asset?->name ? ' · '.$row->asset->name : ''),
            default => (string) $row->id,
        };
    }

    /**
     * @return list<array{label: string, value: string|int|null, mono?: bool}>
     */
    private function trashFields(mixed $row): array
    {
        if ($row instanceof Asset) {
            return [
                ['label' => 'Nama', 'value' => $row->name],
                ['label' => 'Kode', 'value' => $row->code, 'mono' => true],
                ['label' => 'Serial', 'value' => $row->serial, 'mono' => true],
                ['label' => 'Barcode', 'value' => $row->barcode ?: $row->code, 'mono' => true],
                ['label' => 'Kategori', 'value' => $row->category],
                ['label' => 'Merek', 'value' => $row->brand],
                ['label' => 'Prosesor', 'value' => $row->processor],
                ['label' => 'Tipe Prosesor', 'value' => $row->processor_type],
                ['label' => 'GPU', 'value' => $row->gpu],
                ['label' => 'Tipe GPU', 'value' => $row->gpu_type],
                ['label' => 'RAM', 'value' => $row->ram],
                ['label' => 'Storage', 'value' => $row->storage],
                ['label' => 'Status', 'value' => $row->status],
                ['label' => 'Kondisi', 'value' => $row->condition],
                ['label' => 'Departemen', 'value' => $row->department],
                ['label' => 'Pengguna', 'value' => $row->assigned_to ?: 'Belum di-assign'],
                ['label' => 'Lokasi', 'value' => $row->location],
                ['label' => 'Harga beli', 'value' => $row->price],
                ['label' => 'Tanggal beli', 'value' => $row->purchase_date?->toDateString()],
                ['label' => 'Garansi', 'value' => $row->warranty_end?->toDateString()],
            ];
        }

        if ($row instanceof Part) {
            return [
                ['label' => 'Nama', 'value' => $row->name],
                ['label' => 'Kode', 'value' => $row->code, 'mono' => true],
                ['label' => 'Serial', 'value' => $row->serial, 'mono' => true],
                ['label' => 'Barcode', 'value' => $row->barcode ?: $row->code, 'mono' => true],
                ['label' => 'Kategori', 'value' => $row->category],
                ['label' => 'Spesifikasi', 'value' => $row->spec],
                ['label' => 'Qty', 'value' => $row->quantity],
                ['label' => 'Lokasi', 'value' => $row->location],
                ['label' => 'Pengguna', 'value' => $row->assigned_to ?: 'Belum di-assign'],
                ['label' => 'Tanggal beli', 'value' => $row->purchase_date?->toDateString()],
                ['label' => 'Catatan', 'value' => $row->notes],
            ];
        }

        if ($row instanceof PartInstallation) {
            return [
                ['label' => 'Part', 'value' => $row->part ? $row->part->name.' · '.$row->part->code : null],
                ['label' => 'Jumlah', 'value' => $row->quantity],
                ['label' => 'Dipasang di', 'value' => $row->asset ? $row->asset->name.' · '.$row->asset->code : null],
                ['label' => 'Pengguna', 'value' => $row->asset?->assigned_to],
                ['label' => 'Tanggal pasang', 'value' => $row->installed_on?->toDateString()],
                ['label' => 'Dipasang oleh', 'value' => $row->installed_by],
                ['label' => 'Catatan', 'value' => $row->notes],
            ];
        }

        if ($row instanceof Subscription) {
            return [
                ['label' => 'Nama', 'value' => $row->name],
                ['label' => 'Vendor', 'value' => $row->vendor],
                ['label' => 'Divisi', 'value' => $row->department],
                ['label' => 'Link web', 'value' => $row->website_url],
                ['label' => 'Alasan pakai service', 'value' => $row->usage_reason],
                ['label' => 'Siklus', 'value' => $row->billing_cycle === 'yearly' ? 'Tahunan' : 'Bulanan'],
                ['label' => 'Mata uang', 'value' => $row->currency],
                ['label' => 'Biaya', 'value' => $row->amount],
                ['label' => 'Status', 'value' => $row->status],
                ['label' => 'Mulai', 'value' => $row->started_on?->toDateString()],
                ['label' => 'Catatan', 'value' => $row->notes],
            ];
        }

        if ($row instanceof Repair) {
            return [
                ['label' => 'Perangkat', 'value' => $row->asset ? $row->asset->name.' · '.$row->asset->code : null],
                ['label' => 'Vendor', 'value' => $row->vendor],
                ['label' => 'Tanggal mulai', 'value' => $row->started_on?->toDateString()],
                ['label' => 'Perkiraan selesai', 'value' => $row->estimated_done_on?->toDateString()],
                ['label' => 'Tanggal selesai', 'value' => $row->completed_on?->toDateString()],
                ['label' => 'Status', 'value' => $row->status],
                ['label' => 'Biaya', 'value' => $row->cost],
                ['label' => 'Catatan kerusakan', 'value' => $row->notes],
            ];
        }

        if ($row instanceof Handover) {
            return [
                ['label' => 'Karyawan', 'value' => $row->employee_name],
                ['label' => 'Divisi', 'value' => $row->department],
                ['label' => 'Perangkat', 'value' => $row->asset ? $row->asset->name.' · '.$row->asset->code : null],
                ['label' => 'Alasan', 'value' => $row->reason],
                ['label' => 'Tanggal terima', 'value' => $row->received_on?->toDateString()],
                ['label' => 'Catatan', 'value' => $row->notes],
            ];
        }

        if ($row instanceof Rental) {
            return [
                ['label' => 'Peminjam', 'value' => $row->borrower],
                ['label' => 'Divisi', 'value' => $row->department],
                ['label' => 'Perangkat', 'value' => $row->asset ? $row->asset->name.' · '.$row->asset->code : null],
                ['label' => 'Tanggal pinjam', 'value' => $row->rented_on?->toDateString()],
                ['label' => 'Jatuh tempo', 'value' => $row->due_on?->toDateString()],
                ['label' => 'Tanggal kembali', 'value' => $row->returned_on?->toDateString()],
                ['label' => 'Status', 'value' => $row->status],
                ['label' => 'Catatan', 'value' => $row->notes],
            ];
        }

        return [];
    }

    /**
     * @param  list<array{type: string, id: int}>|null  $selected
     * @return array{assets: list<int>, parts: list<int>, subscriptions: list<int>, part_history: list<int>, repair: list<int>, handover: list<int>, rental: list<int>}
     */
    private function selectedTrashIds(?array $selected): array
    {
        $ids = [
            'assets' => [],
            'parts' => [],
            'subscriptions' => [],
            'part_history' => [],
            'repair' => [],
            'handover' => [],
            'rental' => [],
        ];

        foreach ($selected ?? [] as $item) {
            $id = (int) $item['id'];
            match ($item['type']) {
                'hardware', 'stock' => $ids['assets'][] = $id,
                'part' => $ids['parts'][] = $id,
                'subscription' => $ids['subscriptions'][] = $id,
                'part_history' => $ids['part_history'][] = $id,
                'repair' => $ids['repair'][] = $id,
                'handover' => $ids['handover'][] = $id,
                'rental' => $ids['rental'][] = $id,
                default => null,
            };
        }

        return $ids;
    }

    private function trashModel(string $type): string
    {
        return match ($type) {
            'hardware', 'stock' => Asset::class,
            'part' => Part::class,
            'part_history' => PartInstallation::class,
            'subscription' => Subscription::class,
            'repair' => Repair::class,
            'handover' => Handover::class,
            'rental' => Rental::class,
            default => throw ValidationException::withMessages(['type' => 'Jenis data tidak dikenali.']),
        };
    }
}

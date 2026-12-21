<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Part;
use App\Models\PartInstallation;
use App\Models\Repair;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperationsModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_overview_returns_summary_counts(): void
    {
        Asset::factory()->create();
        Asset::factory()->assigned()->create();
        Subscription::factory()->create();

        $this->getJson('/api/overview')
            ->assertOk()
            ->assertJsonPath('kpis.stock', 1)
            ->assertJsonPath('kpis.in_use', 1)
            ->assertJsonPath('kpis.subscriptions', 1);
    }

    public function test_rental_removes_laptop_from_stock_and_return_restores_it(): void
    {
        $asset = Asset::factory()->create(['condition' => 'Baik']);

        $rentalId = $this->postJson('/api/rentals', [
            'asset_id' => $asset->id,
            'borrower' => 'Sinta Lestari',
            'department' => 'HR',
            'rented_on' => now()->toDateString(),
            'due_on' => now()->addDays(5)->toDateString(),
        ])->assertCreated()->json('id');

        $this->assertSame('rented', $asset->fresh()->placement);
        $this->getJson('/api/stock-laptops')->assertOk()->assertJsonPath('meta.total', 0);

        $this->postJson("/api/rentals/{$rentalId}/return", [
            'returned_on' => now()->toDateString(),
            'condition_in' => 'Cukup',
        ])->assertOk();

        $asset->refresh();
        $this->assertSame('stock', $asset->placement);
        $this->assertSame('Cukup', $asset->condition);
        $this->getJson('/api/stock-laptops')->assertOk()->assertJsonPath('meta.total', 1);
    }

    public function test_deleting_part_history_restores_part_stock(): void
    {
        $part = Part::factory()->create(['quantity' => 3]);
        $asset = Asset::factory()->assigned()->create();

        $installationId = $this->postJson('/api/part-installations', [
            'part_id' => $part->id,
            'asset_id' => $asset->id,
            'quantity' => 2,
            'installed_on' => now()->toDateString(),
            'installed_by' => 'Andi Pratama',
        ])->assertCreated()->json('id');

        $this->assertSame(1, $part->fresh()->quantity);

        $this->deleteJson("/api/part-installations/{$installationId}")->assertOk();

        $this->assertSame(3, $part->fresh()->quantity);
        $this->assertTrue(PartInstallation::withTrashed()->find($installationId)->trashed());
    }

    public function test_warranty_repair_cost_is_zero(): void
    {
        $asset = Asset::factory()->assigned()->create([
            'warranty_end' => now()->addMonths(4)->toDateString(),
        ]);

        $this->postJson('/api/repairs', [
            'asset_id' => $asset->id,
            'vendor' => 'Servis Jaya',
            'started_on' => now()->toDateString(),
            'cost' => 900000,
        ])
            ->assertCreated()
            ->assertJsonPath('warranty_covered', true)
            ->assertJsonPath('cost', 0);

        $this->assertSame('repair', $asset->fresh()->placement);
    }

    public function test_resign_handover_deactivates_employee_and_can_return_to_stock(): void
    {
        $asset = Asset::factory()->assigned()->create([
            'assigned_to' => 'Budi Santoso',
            'department' => 'Finance',
        ]);

        $handoverId = $this->postJson('/api/handovers', [
            'asset_id' => $asset->id,
            'employee_name' => 'Budi Santoso',
            'department' => 'Finance',
            'reason' => 'resign',
            'received_on' => now()->toDateString(),
        ])->assertCreated()->json('id');

        $this->assertDatabaseHas('employees', [
            'name' => 'Budi Santoso',
            'is_active' => false,
        ]);

        $this->postJson("/api/handovers/{$handoverId}/stock")->assertOk();
        $this->assertSame('stock', $asset->fresh()->placement);
    }

    public function test_deleted_hardware_can_be_restored_from_trash(): void
    {
        $asset = Asset::factory()->assigned()->create();

        $this->deleteJson("/api/hardware-assets/{$asset->id}")->assertOk();
        $this->assertSoftDeleted($asset);

        $this->postJson('/api/trash/restore', [
            'type' => 'hardware',
            'id' => $asset->id,
        ])->assertOk();

        $this->assertNull($asset->fresh()->deleted_at);
    }

    public function test_completed_repair_moves_to_archive(): void
    {
        $asset = Asset::factory()->create(['warranty_end' => now()->subDay()->toDateString()]);
        $repair = Repair::factory()->create([
            'asset_id' => $asset->id,
            'warranty_covered' => false,
            'cost' => 500000,
            'previous_placement' => 'stock',
            'previous_status' => 'Tersedia',
        ]);
        $asset->update(['placement' => 'repair', 'status' => 'Perbaikan']);

        $this->postJson("/api/repairs/{$repair->id}/complete", [
            'completed_on' => now()->toDateString(),
            'paid_on' => now()->toDateString(),
            'cost' => 500000,
        ])->assertOk();

        $this->getJson('/api/repairs?scope=completed')
            ->assertOk()
            ->assertJsonPath('data.0.id', $repair->id);
    }
}

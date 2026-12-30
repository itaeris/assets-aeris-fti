<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Part;
use App\Models\User;
use App\Services\HardwarePartConverter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_monitor_inventory_lists_stock_and_assigned_monitors_only(): void
    {
        $this->actingAsAdmin();
        Asset::factory()->create(['name' => 'Monitor Stok', 'category' => 'Monitor', 'serial' => 'MON-STK', 'placement' => 'stock']);
        Asset::factory()->assigned()->create(['name' => 'Monitor Dipakai', 'category' => 'Monitor', 'serial' => 'MON-ASN']);
        Asset::factory()->create(['name' => 'Laptop Stok', 'category' => 'Laptop', 'serial' => 'LP-STK', 'placement' => 'stock']);

        $this->getJson('/api/inventory/monitor')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonFragment(['name' => 'Monitor Stok'])
            ->assertJsonFragment(['name' => 'Monitor Dipakai'])
            ->assertJsonMissing(['name' => 'Laptop Stok']);
    }

    public function test_laptop_pc_inventory_includes_desktop_computers(): void
    {
        $this->actingAsAdmin();
        Asset::factory()->create(['name' => 'ThinkCentre', 'category' => 'PC Desktop', 'serial' => 'PC-001', 'placement' => 'stock']);

        $this->getJson('/api/inventory/laptop-pc')
            ->assertOk()
            ->assertJsonFragment(['name' => 'ThinkCentre']);
    }

    public function test_inventory_item_preview_opens_stock_monitor_by_barcode(): void
    {
        $this->actingAsAdmin();
        $asset = Asset::factory()->create([
            'name' => 'Xiaomi Monitor',
            'category' => 'Monitor',
            'serial' => 'XM-001',
            'barcode' => 'IT-AERIS-MONITOR-20260827',
            'placement' => 'stock',
        ]);

        $this->getJson('/api/inventory-items/'.$asset->barcode)
            ->assertOk()
            ->assertJsonPath('id', $asset->id)
            ->assertJsonPath('category', 'Monitor');
    }

    public function test_overview_counts_monitor_and_ups_separately_from_laptops(): void
    {
        $this->actingAsAdmin();
        Asset::factory()->assigned()->create(['category' => 'Laptop', 'serial' => 'LP-OV-1']);
        Asset::factory()->create(['category' => 'Monitor', 'serial' => 'MON-OV-1', 'placement' => 'stock']);
        Asset::factory()->assigned()->create(['category' => 'UPS', 'serial' => 'UPS-OV-1']);

        $this->getJson('/api/overview')
            ->assertOk()
            ->assertJsonPath('assets_by_category.0.name', 'Laptop/PC')
            ->assertJsonPath('assets_by_category.0.total', 1)
            ->assertJsonPath('assets_by_category.1.name', 'Monitor')
            ->assertJsonPath('assets_by_category.1.stock', 1)
            ->assertJsonPath('assets_by_category.5.name', 'UPS')
            ->assertJsonPath('assets_by_category.5.in_use', 1);
    }

    public function test_shared_network_asset_ignores_user_assignment(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/assets', [
            'name' => 'Router Mikrotik RouterBoard RB-450GX4',
            'category' => 'Network',
            'brand' => 'Mikrotik',
            'serial' => 'NET-SHARE-001',
            'status' => 'Tersedia',
            'condition' => 'Baik',
            'department' => 'IT',
            'assigned_to' => 'Dwiki Arlian Maulana',
            'location' => 'Warehouse',
            'purchase_date' => now()->toDateString(),
        ])
            ->assertCreated()
            ->assertJsonPath('assigned_to', null)
            ->assertJsonPath('placement', 'stock');
    }

    public function test_returns_403_when_user_cannot_access_monitor_menu(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
            'menu_permissions' => ['laptop-pc'],
        ]);
        $this->withToken($user->issueApiToken());

        $this->getJson('/api/inventory/monitor')
            ->assertForbidden()
            ->assertJsonPath('message', 'Anda tidak punya akses ke menu ini.');
    }

    public function test_monitor_part_is_converted_into_a_hardware_asset(): void
    {
        $part = Part::factory()->create([
            'name' => 'Xiaomi Mi Monitor 34',
            'category' => 'Monitor',
            'serial' => 'G34WQI-001',
            'barcode' => 'IT-AERIS-PART-MONITOR-20260827',
            'assigned_to' => 'Dwiki Arlian Maulana',
            'location' => 'Headquarter',
            'purchase_date' => '2026-08-27',
        ]);

        $migration = require database_path('migrations/2026_12_30_142946_convert_hardware_parts_and_menu_permissions.php');
        $migration->up();

        $this->assertSoftDeleted('parts', ['id' => $part->id]);
        $this->assertDatabaseHas('assets', [
            'name' => 'Xiaomi Mi Monitor 34',
            'category' => 'Monitor',
            'serial' => 'G34WQI-001',
            'barcode' => 'IT-AERIS-PART-MONITOR-20260827',
            'assigned_to' => 'Dwiki Arlian Maulana',
            'placement' => 'assigned',
        ]);
    }

    public function test_existing_ups_and_monitor_parts_move_without_reentry_and_hdd_stays(): void
    {
        $ups = Part::factory()->create([
            'code' => 'PRT-0002',
            'name' => 'APC Back-UPS 1600VA 230V Universal Sockets - BX1600MI-MS',
            'category' => 'UPS',
            'serial' => '9B2521A07758',
            'barcode' => 'IT-AERIS-PART-UPS-20261208',
            'spec' => '1600VA 230V',
            'quantity' => 1,
            'assigned_to' => null,
            'location' => 'Headquarter',
            'purchase_date' => '2026-12-08',
        ]);
        $monitor = Part::factory()->create([
            'code' => 'PRT-0003',
            'name' => 'Xiaomi Mi Monitor 34" G34WQi 2026 WQHD Ultrawide 180Hz Curved Gaming',
            'category' => 'Monitor',
            'serial' => '-',
            'barcode' => 'IT-AERIS-PART-MONITOR-20260827',
            'spec' => 'WQHD Ultrawide 180Hz',
            'quantity' => 1,
            'assigned_to' => 'Dwiki Arlian Maulana',
            'location' => 'Headquarter',
            'purchase_date' => '2026-08-27',
        ]);
        $hdd = Part::factory()->create([
            'code' => 'PRT-0001',
            'name' => 'Hardisk WD Passport 2TB',
            'category' => 'HDD',
            'serial' => 'WX52A164L55P',
            'barcode' => 'IT-AERIS-PART-HDD-20260910',
            'quantity' => 1,
            'assigned_to' => 'Dwiki Arlian Maulana',
        ]);

        (new HardwarePartConverter)->convert();

        $this->assertSoftDeleted('parts', ['id' => $ups->id]);
        $this->assertSoftDeleted('parts', ['id' => $monitor->id]);
        $this->assertDatabaseHas('parts', ['id' => $hdd->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('assets', [
            'name' => 'APC Back-UPS 1600VA 230V Universal Sockets - BX1600MI-MS',
            'category' => 'UPS',
            'brand' => 'APC',
            'serial' => '9B2521A07758',
            'barcode' => 'IT-AERIS-PART-UPS-20261208',
            'placement' => 'stock',
            'assigned_to' => null,
        ]);
        $this->assertDatabaseHas('assets', [
            'name' => 'Xiaomi Mi Monitor 34" G34WQi 2026 WQHD Ultrawide 180Hz Curved Gaming',
            'category' => 'Monitor',
            'brand' => 'Xiaomi',
            'serial' => 'PRT-0003',
            'barcode' => 'IT-AERIS-PART-MONITOR-20260827',
            'assigned_to' => 'Dwiki Arlian Maulana',
            'placement' => 'assigned',
        ]);
        $this->assertDatabaseMissing('assets', ['serial' => 'WX52A164L55P']);
    }
}

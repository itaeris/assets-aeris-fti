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

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsAdmin();
    }

    public function test_asset_stores_processor_ram_and_storage_separately(): void
    {
        $this->postJson('/api/assets', [
            'name' => 'Asus Zenbook 14',
            'category' => 'Laptop',
            'brand' => 'ASUS',
            'processor' => 'Intel',
            'processor_type' => 'Intel Core i5',
            'ram' => '16GB',
            'storage' => '512GB SSD',
            'gpu' => 'NVIDIA',
            'gpu_type' => 'NVIDIA GeForce RTX 4050',
            'serial' => 'ZB-001',
            'price' => 15000000,
            'status' => 'Tersedia',
            'condition' => 'Baik',
            'department' => 'IT',
            'location' => 'Warehouse',
            'purchase_date' => now()->toDateString(),
        ])
            ->assertCreated()
            ->assertJsonPath('processor', 'Intel')
            ->assertJsonPath('processor_type', 'Intel Core i5')
            ->assertJsonPath('ram', '16GB')
            ->assertJsonPath('storage', '512GB SSD')
            ->assertJsonPath('gpu', 'NVIDIA')
            ->assertJsonPath('gpu_type', 'NVIDIA GeForce RTX 4050')
            ->assertJsonPath('specs', 'Prosesor Intel Core i5 · GPU NVIDIA GeForce RTX 4050 · RAM 16GB · Storage 512GB SSD')
            ->assertJsonPath('barcode', 'IT-AERIS-LP-'.now()->format('Ymd'));
    }

    public function test_fti_asset_barcode_uses_the_fti_brand_code(): void
    {
        $this->postJson('/api/assets', [
            'name' => 'Lenovo ThinkPad T14',
            'category' => 'Laptop',
            'brand' => 'Lenovo',
            'company' => 'fti',
            'serial' => 'FTI-LP-001',
            'status' => 'Tersedia',
            'condition' => 'Baik',
            'department' => 'IT',
            'location' => 'Warehouse',
            'purchase_date' => '2026-12-21',
        ])
            ->assertCreated()
            ->assertJsonPath('company', 'fti')
            ->assertJsonPath('company_name', 'From This Island')
            ->assertJsonPath('barcode', 'IT-FTI-LP-20261221');
    }

    public function test_fti_part_barcode_uses_the_fti_brand_code(): void
    {
        $this->postJson('/api/parts', [
            'name' => 'SSD 1TB',
            'serial' => 'FTI-SSD-001',
            'category' => 'SSD',
            'company' => 'fti',
            'quantity' => 1,
            'location' => 'Warehouse',
            'purchase_date' => '2026-12-21',
        ])
            ->assertCreated()
            ->assertJsonPath('company', 'fti')
            ->assertJsonPath('barcode', 'IT-FTI-PART-SSD-20261221');
    }

    public function test_asset_can_be_created_without_a_purchase_price(): void
    {
        $this->postJson('/api/assets', [
            'name' => 'Lenovo Ideapad Slim 5',
            'category' => 'Laptop',
            'brand' => 'Lenovo',
            'serial' => 'NO-PRICE-001',
            'status' => 'Tersedia',
            'condition' => 'Baik',
            'department' => 'IT',
            'location' => 'Warehouse',
            'purchase_date' => now()->toDateString(),
        ])
            ->assertCreated()
            ->assertJsonPath('price', null);
    }

    public function test_new_asset_code_skips_codes_held_by_trashed_assets(): void
    {
        $trashed = Asset::factory()->create(['code' => 'AST-0001', 'serial' => 'TRASH-CODE-001']);
        $trashed->delete();

        $this->postJson('/api/assets', [
            'name' => 'Lenovo Ideapad Slim 5',
            'category' => 'Laptop',
            'brand' => 'Lenovo',
            'serial' => 'LIVE-CODE-001',
            'price' => 10362772,
            'status' => 'Tersedia',
            'condition' => 'Sangat Baik',
            'department' => 'IT',
            'location' => 'Headquarter',
            'purchase_date' => now()->toDateString(),
        ])
            ->assertCreated()
            ->assertJsonPath('code', 'AST-0002');
    }

    public function test_asset_accepts_custom_status_condition_department_and_location(): void
    {
        $this->postJson('/api/assets', [
            'name' => 'Lenovo Ideapad Slim 5i',
            'category' => 'Laptop',
            'brand' => 'Lenovo',
            'serial' => 'LN-CUSTOM-001',
            'price' => 12000000,
            'status' => 'Cadangan',
            'condition' => 'Refurbished',
            'department' => 'GA',
            'location' => 'Gudang Lt 2',
            'purchase_date' => now()->toDateString(),
        ])
            ->assertCreated()
            ->assertJsonPath('status', 'Cadangan')
            ->assertJsonPath('condition', 'Refurbished')
            ->assertJsonPath('department', 'GA')
            ->assertJsonPath('location', 'Gudang Lt 2');
    }

    public function test_second_laptop_in_the_same_year_gets_a_unique_barcode(): void
    {
        $payload = [
            'name' => 'Asus Zenbook 14',
            'category' => 'Laptop',
            'brand' => 'ASUS',
            'serial' => 'ZB-010',
            'price' => 15000000,
            'status' => 'Tersedia',
            'condition' => 'Baik',
            'department' => 'IT',
            'location' => 'Warehouse',
            'purchase_date' => '2023-05-09',
        ];

        $this->postJson('/api/assets', $payload)->assertCreated()
            ->assertJsonPath('barcode', 'IT-AERIS-LP-20230509');

        $this->postJson('/api/assets', [...$payload, 'serial' => 'ZB-011'])->assertCreated()
            ->assertJsonPath('barcode', 'IT-AERIS-LP-20230509-2');
    }

    public function test_asset_requires_location(): void
    {
        $this->postJson('/api/assets', [
            'name' => 'Asus Zenbook 14',
            'category' => 'Laptop',
            'brand' => 'ASUS',
            'serial' => 'ZB-002',
            'price' => 15000000,
            'status' => 'Tersedia',
            'condition' => 'Baik',
            'department' => 'IT',
            'purchase_date' => now()->toDateString(),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('location')
            ->assertJsonPath('errors.location.0', 'Lokasi wajib dipilih.');
    }

    public function test_overview_returns_summary_counts(): void
    {
        Asset::factory()->create();
        Asset::factory()->assigned()->create();
        Part::factory()->create(['category' => 'HDD', 'quantity' => 3]);
        Subscription::factory()->create();

        $this->getJson('/api/overview')
            ->assertOk()
            ->assertJsonPath('kpis.stock', 1)
            ->assertJsonPath('kpis.part_stock', 3)
            ->assertJsonPath('kpis.in_use', 1)
            ->assertJsonPath('kpis.subscriptions', 1)
            ->assertJsonPath('parts_by_category.0.name', 'HDD')
            ->assertJsonPath('parts_by_category.0.quantity', 3)
            ->assertJsonPath('assets_by_category.0.key', 'laptop-pc')
            ->assertJsonPath('assets_by_category.0.total', 2)
            ->assertJsonPath('assets_by_category.0.in_use', 1)
            ->assertJsonPath('assets_by_category.0.stock', 1);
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

    public function test_part_installation_can_be_saved_without_a_part(): void
    {
        $asset = Asset::factory()->create();

        $this->postJson('/api/part-installations', [
            'asset_id' => $asset->id,
            'quantity' => 1,
            'installed_on' => now()->toDateString(),
            'installed_by' => 'Andi Pratama',
        ])
            ->assertCreated()
            ->assertJsonPath('part', null)
            ->assertJsonPath('asset.id', $asset->id);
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

        $this->getJson('/api/trash')
            ->assertOk()
            ->assertJsonPath('data.0.type', 'part_history')
            ->assertJsonPath('data.0.label', $part->name.' dipasang di '.$asset->name);
    }

    public function test_part_requires_a_unique_serial_number(): void
    {
        Part::factory()->create(['serial' => 'HDD-001']);

        $this->postJson('/api/parts', [
            'name' => 'Hardisk 2TB',
            'category' => 'HDD',
            'quantity' => 1,
        ])->assertUnprocessable()->assertJsonValidationErrors('serial');

        $this->postJson('/api/parts', [
            'name' => 'Hardisk 2TB',
            'serial' => 'HDD-001',
            'category' => 'HDD',
            'quantity' => 1,
        ])->assertUnprocessable()->assertJsonValidationErrors('serial');

        $this->postJson('/api/parts', [
            'name' => 'Hardisk 2TB',
            'serial' => 'HDD-2TB-001',
            'category' => 'HDD',
            'quantity' => 1,
            'location' => 'Warehouse',
            'purchase_date' => '2023-05-09',
        ])
            ->assertCreated()
            ->assertJsonPath('serial', 'HDD-2TB-001')
            ->assertJsonPath('barcode', 'IT-AERIS-PART-HDD-20230509');

        $this->getJson('/api/parts/IT-AERIS-PART-HDD-20230509')
            ->assertOk()
            ->assertJsonPath('name', 'Hardisk 2TB')
            ->assertJsonPath('serial', 'HDD-2TB-001');
    }

    public function test_part_accepts_a_custom_category(): void
    {
        $this->postJson('/api/parts', [
            'name' => 'Webcam Logitech C920',
            'serial' => 'CAM-CUSTOM-001',
            'category' => 'Webcam',
            'quantity' => 1,
            'location' => 'Warehouse',
            'purchase_date' => '2026-12-21',
        ])
            ->assertCreated()
            ->assertJsonPath('category', 'Webcam')
            ->assertJsonPath('barcode', 'IT-AERIS-PART-WEBCAM-20261221');
    }

    public function test_part_barcode_includes_category_and_stays_unique_on_the_same_date(): void
    {
        $this->postJson('/api/parts', [
            'name' => 'SSD Samsung 1TB',
            'serial' => 'SSD-001',
            'category' => 'SSD',
            'quantity' => 1,
            'location' => 'Warehouse',
            'purchase_date' => '2026-12-21',
        ])
            ->assertCreated()
            ->assertJsonPath('barcode', 'IT-AERIS-PART-SSD-20261221');

        $this->postJson('/api/parts', [
            'name' => 'SSD Samsung 2TB',
            'serial' => 'SSD-002',
            'category' => 'SSD',
            'quantity' => 1,
            'location' => 'Warehouse',
            'purchase_date' => '2026-12-21',
        ])
            ->assertCreated()
            ->assertJsonPath('barcode', 'IT-AERIS-PART-SSD-20261221-2');

        $hdd = $this->postJson('/api/parts', [
            'name' => 'Hardisk WD 2TB',
            'serial' => 'HDD-002',
            'category' => 'HDD',
            'quantity' => 1,
            'location' => 'Warehouse',
            'purchase_date' => '2026-12-21',
        ])
            ->assertCreated()
            ->assertJsonPath('barcode', 'IT-AERIS-PART-HDD-20261221')
            ->json();

        $this->putJson('/api/parts/'.$hdd['id'], [
            'name' => 'Hardisk WD 2TB',
            'serial' => 'HDD-002',
            'category' => 'SSD',
            'quantity' => 1,
            'location' => 'Warehouse',
            'purchase_date' => '2026-12-21',
        ])
            ->assertOk()
            ->assertJsonPath('barcode', 'IT-AERIS-PART-SSD-20261221-3');
    }

    public function test_hardware_assets_search_finds_device_by_serial_number(): void
    {
        $match = Asset::factory()->assigned()->create([
            'serial' => 'SN-SEARCH-001',
            'barcode' => 'IT-AERIS-LP-SEARCH-001',
        ]);
        Asset::factory()->assigned()->create([
            'serial' => 'SN-OTHER-002',
            'barcode' => 'IT-AERIS-LP-OTHER-002',
        ]);

        $this->getJson('/api/hardware-assets?search=SN-SEARCH-001')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id)
            ->assertJsonPath('data.0.serial', 'SN-SEARCH-001');
    }

    public function test_hardware_assets_search_finds_device_by_barcode(): void
    {
        $match = Asset::factory()->assigned()->create([
            'serial' => 'SN-BARCODE-001',
            'barcode' => 'IT-AERIS-LP-BARCODE-001',
        ]);
        Asset::factory()->assigned()->create([
            'serial' => 'SN-BARCODE-002',
            'barcode' => 'IT-AERIS-LP-BARCODE-002',
        ]);

        $this->getJson('/api/hardware-assets?search=IT-AERIS-LP-BARCODE-001')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id)
            ->assertJsonPath('data.0.barcode', 'IT-AERIS-LP-BARCODE-001');
    }

    public function test_hardware_preview_includes_parts_assigned_to_the_same_user(): void
    {
        $asset = Asset::factory()->assigned()->create([
            'assigned_to' => 'Dwiki Arlian Maulana',
            'barcode' => 'IT-AERIS-LP-20260818',
        ]);
        $part = Part::factory()->create([
            'name' => 'Hardisk WD Passport 2TB',
            'category' => 'HDD',
            'assigned_to' => 'Dwiki Arlian Maulana',
            'barcode' => 'IT-AERIS-PART-HDD-20261221',
        ]);
        Part::factory()->create([
            'name' => 'SSD Cadangan',
            'category' => 'SSD',
            'assigned_to' => 'User Lain',
        ]);

        $this->getJson('/api/hardware-assets/'.$asset->barcode)
            ->assertOk()
            ->assertJsonPath('assigned_parts.0.id', $part->id)
            ->assertJsonPath('assigned_parts.0.name', 'Hardisk WD Passport 2TB')
            ->assertJsonPath('assigned_parts.0.barcode', 'IT-AERIS-PART-HDD-20261221')
            ->assertJsonCount(1, 'assigned_parts');
    }

    public function test_part_can_be_assigned_to_a_user(): void
    {
        $this->postJson('/api/parts', [
            'name' => 'Hardisk WD Passport 2TB',
            'serial' => 'WX52A164L55P',
            'category' => 'HDD',
            'quantity' => 1,
            'location' => 'Headquarter',
            'assigned_to' => 'Aeris',
            'purchase_date' => '2026-12-21',
        ])
            ->assertCreated()
            ->assertJsonPath('assigned_to', 'Aeris');

        $part = Part::query()->where('serial', 'WX52A164L55P')->firstOrFail();

        $this->putJson("/api/parts/{$part->id}", [
            'name' => $part->name,
            'serial' => $part->serial,
            'category' => $part->category,
            'quantity' => $part->quantity,
            'location' => $part->location,
            'assigned_to' => null,
            'purchase_date' => '2026-12-21',
        ])
            ->assertOk()
            ->assertJsonPath('assigned_to', null);

        $this->assertDatabaseHas('parts', [
            'id' => $part->id,
            'assigned_to' => null,
        ]);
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
            'notes' => 'Layar retak',
        ])
            ->assertCreated()
            ->assertJsonPath('warranty_covered', true)
            ->assertJsonPath('cost', 0);

        $this->assertSame('repair', $asset->fresh()->placement);

        $this->getJson('/api/hardware-assets')
            ->assertOk()
            ->assertJsonPath('data.0.id', $asset->id)
            ->assertJsonPath('data.0.placement', 'repair')
            ->assertJsonPath('data.0.assigned_to', $asset->assigned_to);

        $this->getJson('/api/hardware-assets/'.$asset->barcode)
            ->assertOk()
            ->assertJsonPath('id', $asset->id);

        $this->getJson('/api/repairs?scope=all&asset_id='.$asset->id)
            ->assertOk()
            ->assertJsonPath('data.0.asset.id', $asset->id)
            ->assertJsonPath('data.0.vendor', 'Servis Jaya')
            ->assertJsonPath('data.0.notes', 'Layar retak');
    }

    public function test_completed_repair_can_be_edited(): void
    {
        $asset = Asset::factory()->assigned()->create([
            'warranty_end' => now()->subMonth()->toDateString(),
        ]);

        $repairId = $this->postJson('/api/repairs', [
            'asset_id' => $asset->id,
            'vendor' => 'Servis Jaya',
            'started_on' => now()->toDateString(),
            'cost' => 150000,
            'notes' => 'Keyboard macet',
        ])->assertCreated()->json('id');

        $this->postJson("/api/repairs/{$repairId}/complete", [
            'completed_on' => now()->toDateString(),
            'paid_on' => now()->toDateString(),
            'cost' => 150000,
            'condition' => 'Baik',
        ])->assertOk();

        $this->putJson("/api/repairs/{$repairId}", [
            'vendor' => 'Dokter Laptop',
            'started_on' => now()->toDateString(),
            'completed_on' => now()->toDateString(),
            'paid_on' => now()->toDateString(),
            'cost' => 175000,
            'notes' => 'Keyboard dan touchpad macet',
        ])
            ->assertOk()
            ->assertJsonPath('vendor', 'Dokter Laptop')
            ->assertJsonPath('cost', 175000)
            ->assertJsonPath('notes', 'Keyboard dan touchpad macet');
    }

    public function test_custom_repair_status_is_stored_and_listed_as_open(): void
    {
        $asset = Asset::factory()->assigned()->create();

        $this->postJson('/api/repairs', [
            'asset_id' => $asset->id,
            'vendor' => 'Servis Jaya',
            'started_on' => now()->toDateString(),
            'status' => 'Menunggu sparepart',
            'notes' => 'Layar berkedip',
        ])
            ->assertCreated()
            ->assertJsonPath('status', 'Menunggu sparepart');

        $this->assertDatabaseHas('repairs', [
            'asset_id' => $asset->id,
            'status' => 'Menunggu sparepart',
        ]);
        $this->assertSame('Perbaikan', $asset->fresh()->status);

        $this->getJson('/api/repairs?scope=open')
            ->assertOk()
            ->assertJsonPath('data.0.status', 'Menunggu sparepart');
    }

    public function test_repair_rejects_completed_status_on_create(): void
    {
        $asset = Asset::factory()->assigned()->create();

        $this->postJson('/api/repairs', [
            'asset_id' => $asset->id,
            'vendor' => 'Servis Jaya',
            'started_on' => now()->toDateString(),
            'status' => 'completed',
            'notes' => 'Layar berkedip',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_repair_requires_damage_notes(): void
    {
        $asset = Asset::factory()->assigned()->create();

        $this->postJson('/api/repairs', [
            'asset_id' => $asset->id,
            'vendor' => 'Servis Jaya',
            'started_on' => now()->toDateString(),
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.notes.0', 'Catatan kerusakan wajib diisi.');
    }

    public function test_assigned_hardware_can_update_identity_and_purchase_fields(): void
    {
        $asset = Asset::factory()->assigned()->create([
            'name' => 'Acer Aspire AG14-71M',
            'brand' => 'Acer',
            'serial' => 'ACER-EDIT-001',
            'price' => null,
            'purchase_date' => '2025-12-22',
        ]);

        $this->putJson("/api/assets/{$asset->id}", [
            'name' => 'Acer Aspire AG14-71M OLED',
            'category' => 'Laptop',
            'brand' => 'Acer',
            'serial' => 'ACER-EDIT-001',
            'price' => 12500000,
            'status' => 'Dipakai',
            'condition' => 'Sangat Baik',
            'department' => 'Supply Chain',
            'assigned_to' => $asset->assigned_to,
            'location' => 'Headquarter',
            'purchase_date' => '2025-12-22',
            'processor' => 'Intel',
            'processor_type' => 'Intel(R) Core(TM) Ultra 7 155H',
            'gpu' => 'Intel',
            'gpu_type' => 'Intel(R) Graphics',
            'ram' => '16GB',
            'storage' => '512GB',
        ])
            ->assertOk()
            ->assertJsonPath('name', 'Acer Aspire AG14-71M OLED')
            ->assertJsonPath('price', 12500000)
            ->assertJsonPath('processor_type', 'Intel(R) Core(TM) Ultra 7 155H');
    }

    public function test_updating_purchase_date_regenerates_barcode_and_preview_uses_the_new_code(): void
    {
        $asset = Asset::factory()->assigned()->create([
            'name' => 'Lenovo Idepad Slim 5i Oled',
            'brand' => 'Lenovo',
            'serial' => 'LENOVO-DATE-001',
            'barcode' => 'IT-AERIS-LP-20260818',
            'purchase_date' => '2026-08-18',
        ]);

        $this->putJson("/api/assets/{$asset->id}", [
            'name' => 'Lenovo Idepad Slim 5i Oled',
            'category' => 'Laptop',
            'brand' => 'Lenovo',
            'serial' => 'LENOVO-DATE-001',
            'barcode' => 'IT-AERIS-LP-20260818',
            'status' => 'Dipakai',
            'condition' => 'Baik',
            'department' => 'IT',
            'assigned_to' => $asset->assigned_to,
            'location' => 'Headquarter',
            'purchase_date' => '2026-08-19',
        ])
            ->assertOk()
            ->assertJsonPath('barcode', 'IT-AERIS-LP-20260819');

        $this->getJson('/api/hardware-assets/IT-AERIS-LP-20260818')->assertNotFound();
        $this->getJson('/api/hardware-assets/IT-AERIS-LP-20260819')
            ->assertOk()
            ->assertJsonPath('id', $asset->id)
            ->assertJsonPath('barcode', 'IT-AERIS-LP-20260819');
    }

    public function test_saving_hardware_without_changing_user_does_not_duplicate_holder_history(): void
    {
        $created = $this->postJson('/api/assets', [
            'name' => 'Acer Aspire AG14-71M',
            'category' => 'Laptop',
            'brand' => 'Acer',
            'serial' => 'HOLD-SAME-001',
            'status' => 'Dipakai',
            'condition' => 'Baik',
            'department' => 'Supply Chain',
            'assigned_to' => 'Katarina Pricillya Dadi Dawa',
            'location' => 'Headquarter',
            'purchase_date' => now()->toDateString(),
        ])->assertCreated();

        $id = $created->json('id');

        $this->putJson("/api/hardware-assets/{$id}", [
            'assigned_to' => 'Katarina Pricillya Dadi Dawa',
            'department' => 'Supply Chain',
            'location' => 'Headquarter',
            'condition' => 'Sangat Baik',
        ])->assertOk();

        $this->putJson("/api/assets/{$id}", [
            'name' => 'Acer Aspire AG14-71M',
            'category' => 'Laptop',
            'brand' => 'Acer',
            'serial' => 'HOLD-SAME-001',
            'status' => 'Dipakai',
            'condition' => 'Sangat Baik',
            'department' => 'Supply Chain',
            'assigned_to' => 'Katarina Pricillya Dadi Dawa',
            'location' => 'Headquarter',
            'purchase_date' => now()->toDateString(),
        ])->assertOk();

        $this->getJson("/api/assets/{$id}")
            ->assertOk()
            ->assertJsonCount(1, 'holders')
            ->assertJsonPath('holders.0.order', 1)
            ->assertJsonPath('holders.0.name', 'Katarina Pricillya Dadi Dawa')
            ->assertJsonPath('holders.0.current', true);
    }

    public function test_asset_preview_lists_holders_in_hand_order(): void
    {
        $created = $this->postJson('/api/assets', [
            'name' => 'Lenovo ThinkPad T14',
            'category' => 'Laptop',
            'brand' => 'Lenovo',
            'serial' => 'HOLD-001',
            'price' => 14000000,
            'status' => 'Dipakai',
            'condition' => 'Baik',
            'department' => 'IT',
            'assigned_to' => 'Sinta Lestari',
            'location' => 'Headquarter',
            'purchase_date' => now()->toDateString(),
        ])->assertCreated();

        $id = $created->json('id');

        $this->putJson("/api/assets/{$id}", [
            'name' => 'Lenovo ThinkPad T14',
            'category' => 'Laptop',
            'brand' => 'Lenovo',
            'serial' => 'HOLD-001',
            'price' => 14000000,
            'status' => 'Dipakai',
            'condition' => 'Baik',
            'department' => 'Finance',
            'assigned_to' => 'Budi Santoso',
            'location' => 'Headquarter',
            'purchase_date' => now()->toDateString(),
        ])->assertOk();

        $this->getJson("/api/assets/{$id}")
            ->assertOk()
            ->assertJsonPath('holders.0.order', 1)
            ->assertJsonPath('holders.0.name', 'Sinta Lestari')
            ->assertJsonPath('holders.0.current', false)
            ->assertJsonPath('holders.1.order', 2)
            ->assertJsonPath('holders.1.name', 'Budi Santoso')
            ->assertJsonPath('holders.1.current', true);
    }

    public function test_handover_accepts_a_custom_reason(): void
    {
        $asset = Asset::factory()->assigned()->create([
            'assigned_to' => 'Sinta Lestari',
            'department' => 'IT',
        ]);

        $this->postJson('/api/handovers', [
            'asset_id' => $asset->id,
            'employee_name' => 'Sinta Lestari',
            'department' => 'IT',
            'reason' => 'Mutasi',
            'received_on' => now()->toDateString(),
        ])
            ->assertCreated()
            ->assertJsonPath('reason', 'Mutasi');

        $this->assertDatabaseHas('employees', [
            'name' => 'Sinta Lestari',
            'is_active' => true,
        ]);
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

    public function test_selected_trash_items_can_be_restored_or_permanently_deleted(): void
    {
        $keep = Asset::factory()->assigned()->create(['serial' => 'TRASH-KEEP-001']);
        $restore = Asset::factory()->assigned()->create(['serial' => 'TRASH-RESTORE-001']);
        $purge = Asset::factory()->assigned()->create(['serial' => 'TRASH-PURGE-001']);

        $this->deleteJson("/api/hardware-assets/{$keep->id}")->assertOk();
        $this->deleteJson("/api/hardware-assets/{$restore->id}")->assertOk();
        $this->deleteJson("/api/hardware-assets/{$purge->id}")->assertOk();

        $this->postJson('/api/trash/restore-many', [
            'items' => [['type' => 'hardware', 'id' => $restore->id]],
        ])->assertOk();

        $this->postJson('/api/trash/force-delete', [
            'items' => [['type' => 'hardware', 'id' => $purge->id]],
        ])->assertOk();

        $this->assertNull($restore->fresh()->deleted_at);
        $this->assertDatabaseMissing('assets', ['id' => $purge->id]);
        $this->assertSoftDeleted($keep);
    }

    public function test_empty_trash_permanently_deletes_trashed_items(): void
    {
        $asset = Asset::factory()->assigned()->create();
        $subscription = Subscription::factory()->create();

        $this->deleteJson("/api/hardware-assets/{$asset->id}")->assertOk();
        $this->deleteJson("/api/subscriptions/{$subscription->id}")->assertOk();

        $this->postJson('/api/trash/empty')
            ->assertOk()
            ->assertJsonPath('purged', 2);

        $this->assertDatabaseMissing('assets', ['id' => $asset->id]);
        $this->assertDatabaseMissing('subscriptions', ['id' => $subscription->id]);
        $this->getJson('/api/trash')
            ->assertOk()
            ->assertJsonCount(0, 'data');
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

    public function test_deleted_trash_item_can_be_previewed(): void
    {
        $asset = Asset::factory()->assigned()->create([
            'name' => 'Asus Zenbook 14 UM342Y',
        ]);

        $this->deleteJson("/api/hardware-assets/{$asset->id}")->assertOk();

        $this->getJson('/api/trash/hardware/'.$asset->id)
            ->assertOk()
            ->assertJsonPath('id', $asset->id)
            ->assertJsonPath('type', 'hardware')
            ->assertJsonPath('fields.0.value', 'Asus Zenbook 14 UM342Y');

        $this->getJson('/api/trash/hardware/'.$asset->id)
            ->assertOk();

        $asset->restore();

        $this->getJson('/api/trash/hardware/'.$asset->id)->assertNotFound();
    }

    public function test_trash_includes_thumbnail_for_deleted_hardware(): void
    {
        $asset = Asset::factory()->assigned()->create([
            'name' => 'Asus Zenbook 14 UM342Y',
        ]);
        $image = $asset->images()->create([
            'menu' => 'hardware-asset',
            'filename' => 'zenbook.jpg',
            'original_name' => 'zenbook.jpg',
            'sort_order' => 1,
        ]);

        $this->deleteJson("/api/hardware-assets/{$asset->id}")->assertOk();

        $this->getJson('/api/trash')
            ->assertOk()
            ->assertJsonPath('data.0.id', $asset->id)
            ->assertJsonPath('data.0.images.0.id', $image->id)
            ->assertJsonPath('data.0.images.0.url', '/assets/'.$asset->id.'/images/'.$image->id);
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

        $this->getJson("/api/repairs/{$repair->id}")
            ->assertOk()
            ->assertJsonPath('id', $repair->id)
            ->assertJsonPath('status', 'completed')
            ->assertJsonPath('asset.id', $asset->id);
    }
}

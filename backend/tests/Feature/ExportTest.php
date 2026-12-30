<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Part;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class ExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_401_when_export_is_requested_without_a_token(): void
    {
        $this->getJson('/api/exports/stock-laptop?format=csv')->assertUnauthorized();
    }

    public function test_user_without_menu_permission_cannot_export_that_menu(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
            'menu_permissions' => ['stock-laptop'],
        ]);
        $this->withToken($user->issueApiToken());

        $this->getJson('/api/exports/part-stock?format=csv')
            ->assertForbidden()
            ->assertJsonPath('message', 'Anda tidak punya akses ke menu ini.');
    }

    public function test_stock_laptop_csv_includes_only_stock_devices(): void
    {
        $this->actingAsAdmin();
        Asset::factory()->create(['name' => 'Dell Latitude 5440', 'placement' => 'stock', 'serial' => 'STK-001']);
        Asset::factory()->assigned()->create(['name' => 'ThinkPad Dipakai', 'serial' => 'ASN-001']);

        $response = $this->get('/api/exports/stock-laptop?format=csv');

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = $response->streamedContent();
        $this->assertStringContainsString('Dell Latitude 5440', $csv);
        $this->assertStringNotContainsString('ThinkPad Dipakai', $csv);
        $this->assertStringContainsString('Serial', $csv);
    }

    public function test_hardware_asset_xlsx_is_a_valid_workbook(): void
    {
        $this->actingAsAdmin();
        Asset::factory()->assigned()->create(['name' => 'HP EliteBook 840', 'serial' => 'HW-001']);

        $response = $this->get('/api/exports/hardware-asset?format=xlsx');

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $path = tempnam(sys_get_temp_dir(), 'xlsx-test');
        file_put_contents($path, $response->streamedContent());
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path) === true);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($path);

        $this->assertNotFalse($sheet);
        $this->assertStringContainsString('HP EliteBook 840', $sheet);
    }

    public function test_part_stock_csv_respects_search_filter(): void
    {
        $this->actingAsAdmin();
        Part::factory()->create(['name' => 'SSD NVMe 1TB', 'serial' => 'PART-SSD-1']);
        Part::factory()->create(['name' => 'RAM DDR4 16GB', 'serial' => 'PART-RAM-1']);

        $csv = $this->get('/api/exports/part-stock?format=csv&search=SSD')->assertOk()->streamedContent();

        $this->assertStringContainsString('SSD NVMe 1TB', $csv);
        $this->assertStringNotContainsString('RAM DDR4 16GB', $csv);
    }

    public function test_overview_csv_includes_kpi_rows(): void
    {
        $this->actingAsAdmin();
        Asset::factory()->assigned()->create();

        $csv = $this->get('/api/exports/overview?format=csv')->assertOk()->streamedContent();

        $this->assertStringContainsString('Dipakai karyawan', $csv);
        $this->assertStringContainsString('Ringkasan', $csv);
    }

    public function test_subscription_csv_includes_subscription_name(): void
    {
        $this->actingAsAdmin();
        Subscription::factory()->create(['name' => 'Microsoft 365']);

        $csv = $this->get('/api/exports/subscriptions?format=csv')->assertOk()->streamedContent();

        $this->assertStringContainsString('Microsoft 365', $csv);
    }

    public function test_invalid_export_format_returns_422(): void
    {
        $this->actingAsAdmin();

        $this->getJson('/api/exports/stock-laptop?format=pdf')
            ->assertUnprocessable()
            ->assertJsonPath('errors.format.0', 'Format export harus CSV atau Excel.');
    }

    public function test_unknown_export_menu_returns_404(): void
    {
        $this->actingAsAdmin();

        $this->getJson('/api/exports/not-a-menu?format=csv')->assertNotFound();
    }
}

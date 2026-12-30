<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\LabelPrint;
use App\Models\Part;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LabelPrintTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_401_when_a_part_print_is_logged_without_a_token(): void
    {
        $part = Part::factory()->create();

        $this->postJson('/api/parts/'.$part->id.'/print-logs')->assertUnauthorized();
    }

    public function test_returns_403_when_the_user_cannot_access_part_stock(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
            'menu_permissions' => ['stock-laptop'],
        ]);
        $this->withToken($user->issueApiToken());
        $part = Part::factory()->create();

        $this->postJson('/api/parts/'.$part->id.'/print-logs')
            ->assertForbidden()
            ->assertJsonPath('message', 'Anda tidak punya akses ke menu ini.');
    }

    public function test_returns_404_when_logging_a_print_for_a_missing_part(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/parts/99999/print-logs')->assertNotFound();
    }

    public function test_part_print_is_logged_with_the_print_time(): void
    {
        $this->travelTo('2026-12-30 13:51:00');
        $user = $this->actingAsAdmin();
        $part = Part::factory()->create([
            'barcode' => 'IT-AERIS-PART-HDD-20260910',
        ]);

        $this->postJson('/api/parts/'.$part->id.'/print-logs')
            ->assertCreated()
            ->assertJsonPath('code', 'IT-AERIS-PART-HDD-20260910')
            ->assertJsonPath('printed_by', $user->name)
            ->assertJsonPath('printed_at', '2026-12-30T13:51:00+07:00');

        $this->assertDatabaseHas('label_prints', [
            'printable_type' => 'part',
            'printable_id' => $part->id,
            'user_id' => $user->id,
            'code' => 'IT-AERIS-PART-HDD-20260910',
            'printed_at' => '2026-12-30 13:51:00',
        ]);

        $this->getJson('/api/parts/'.$part->serial)
            ->assertOk()
            ->assertJsonPath('print_logs.0.code', 'IT-AERIS-PART-HDD-20260910')
            ->assertJsonPath('print_logs.0.printed_by', $user->name)
            ->assertJsonPath('print_logs.0.printed_at', '2026-12-30T13:51:00+07:00');
    }

    public function test_asset_print_is_logged_and_shown_on_the_stock_laptop_preview(): void
    {
        $this->travelTo('2026-12-30 09:05:00');
        $user = $this->actingAsAdmin();
        $asset = Asset::factory()->create([
            'barcode' => 'IT-AERIS-LP-20261221',
            'placement' => 'stock',
        ]);

        $this->postJson('/api/assets/'.$asset->id.'/print-logs')
            ->assertCreated()
            ->assertJsonPath('code', 'IT-AERIS-LP-20261221')
            ->assertJsonPath('printed_at', '2026-12-30T09:05:00+07:00');

        $this->assertSame(1, LabelPrint::query()->where('printable_type', 'asset')->where('printable_id', $asset->id)->count());

        $this->getJson('/api/stock-laptops/'.$asset->barcode)
            ->assertOk()
            ->assertJsonPath('print_logs.0.printed_by', $user->name)
            ->assertJsonPath('print_logs.0.printed_at', '2026-12-30T09:05:00+07:00');
    }

    public function test_hardware_asset_preview_includes_print_logs(): void
    {
        $this->travelTo('2026-12-30 16:20:00');
        $this->actingAsAdmin();
        $asset = Asset::factory()->assigned()->create([
            'barcode' => 'IT-AERIS-LP-20261222',
        ]);

        $this->postJson('/api/assets/'.$asset->id.'/print-logs')->assertCreated();

        $this->getJson('/api/hardware-assets/'.$asset->barcode)
            ->assertOk()
            ->assertJsonPath('print_logs.0.printed_at', '2026-12-30T16:20:00+07:00');
    }
}

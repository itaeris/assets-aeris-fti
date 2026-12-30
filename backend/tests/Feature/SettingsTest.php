<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\Asset;
use App\Models\User;
use App\Support\AppSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_401_when_settings_are_requested_without_a_token(): void
    {
        $this->getJson('/api/settings')->assertUnauthorized();
    }

    public function test_authenticated_user_receives_default_operational_settings(): void
    {
        $this->actingAsAdmin();

        $this->getJson('/api/settings')
            ->assertOk()
            ->assertJsonPath('default_company', 'aeris')
            ->assertJsonPath('default_location', 'Warehouse')
            ->assertJsonPath('warranty_years', 3)
            ->assertJsonPath('warranty_alert_days', 90)
            ->assertJsonPath('subscription_reminder_days', [30, 14, 7])
            ->assertJsonPath('lists.storages', ['256GB', '512GB', '1TB'])
            ->assertJsonPath('can_edit', true);
    }

    public function test_non_admin_cannot_update_settings(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
            'menu_permissions' => ['stock-laptop'],
        ]);
        $this->withToken($user->issueApiToken());

        $this->putJson('/api/settings', $this->payload())
            ->assertForbidden()
            ->assertJsonPath('message', 'Hanya admin yang bisa mengubah pengaturan.');
    }

    public function test_admin_can_save_defaults_and_custom_lists(): void
    {
        $this->actingAsAdmin();

        $payload = $this->payload([
            'default_company' => 'fti',
            'default_location' => 'Headquarter',
            'warranty_years' => 2,
            'warranty_alert_days' => 45,
            'subscription_reminder_days' => [21, 10, 3],
            'lists' => [
                ...AppSettings::defaults()['lists'],
                'departments' => ['IT', 'Finance', 'People'],
                'storages' => ['256GB', '512GB', '1TB', '2TB'],
            ],
        ]);

        $this->putJson('/api/settings', $payload)
            ->assertOk()
            ->assertJsonPath('default_company', 'fti')
            ->assertJsonPath('default_location', 'Headquarter')
            ->assertJsonPath('warranty_years', 2)
            ->assertJsonPath('lists.departments', ['IT', 'Finance', 'People'])
            ->assertJsonPath('lists.storages', ['256GB', '512GB', '1TB', '2TB']);

        $this->assertSame('fti', AppSetting::query()->first()?->payload['default_company']);
        $this->assertSame(['IT', 'Finance', 'People'], AppSettings::list('departments'));

        $this->getJson('/api/meta')
            ->assertOk()
            ->assertJsonPath('departments', ['IT', 'Finance', 'People']);
    }

    public function test_custom_department_can_be_used_on_handover_after_it_is_added(): void
    {
        $this->actingAsAdmin();
        $asset = Asset::factory()->assigned()->create();

        $this->postJson('/api/settings/options', [
            'group' => 'departments',
            'value' => 'People',
        ])->assertOk();

        $this->postJson('/api/handovers', [
            'asset_id' => $asset->id,
            'employee_name' => 'Siti Rahma',
            'department' => 'People',
            'reason' => 'Resign',
            'received_on' => now()->toDateString(),
        ])->assertCreated();
    }

    public function test_required_list_cannot_be_emptied(): void
    {
        $this->actingAsAdmin();

        AppSettings::save($this->payload([
            'lists' => [
                ...AppSettings::defaults()['lists'],
                'locations' => ['Warehouse'],
            ],
            'default_location' => 'Warehouse',
        ]));

        $this->deleteJson('/api/settings/options', [
            'group' => 'locations',
            'value' => 'Warehouse',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.value.0', 'Daftar ini harus punya minimal satu pilihan.');
    }

    public function test_warranty_years_must_be_between_1_and_10(): void
    {
        $this->actingAsAdmin();

        $this->putJson('/api/settings', $this->payload(['warranty_years' => 0]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.warranty_years.0', 'Masa garansi minimal 1 tahun.');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            ...AppSettings::defaults(),
            ...$overrides,
            'lists' => [
                ...AppSettings::defaults()['lists'],
                ...($overrides['lists'] ?? []),
            ],
        ];
    }
}

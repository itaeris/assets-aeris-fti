<?php

use App\Services\HardwarePartConverter;
use App\Support\InventoryCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->ensureUpsCategory();
        (new HardwarePartConverter)->convert();
        $this->expandMenuPermissions();
    }

    public function down(): void
    {
        // Hardware parts stay as assets after conversion.
    }

    private function ensureUpsCategory(): void
    {
        $row = DB::table('app_settings')->first();
        if (! $row) {
            return;
        }

        $payload = json_decode((string) $row->payload, true);
        if (! is_array($payload)) {
            return;
        }

        $categories = $payload['lists']['categories'] ?? [];
        if (! is_array($categories) || in_array('UPS', $categories, true)) {
            return;
        }

        $categories[] = 'UPS';
        $payload['lists']['categories'] = array_values($categories);

        DB::table('app_settings')->where('id', $row->id)->update([
            'payload' => json_encode($payload),
            'updated_at' => now(),
        ]);
    }

    private function expandMenuPermissions(): void
    {
        $inventory = InventoryCatalog::keys();

        foreach (DB::table('users')->get(['id', 'menu_permissions']) as $user) {
            $permissions = json_decode((string) $user->menu_permissions, true);
            if (! is_array($permissions)) {
                continue;
            }

            if (! in_array('stock-laptop', $permissions, true) && ! in_array('hardware-asset', $permissions, true)) {
                continue;
            }

            $next = array_values(array_unique([...$permissions, ...$inventory]));
            DB::table('users')->where('id', $user->id)->update([
                'menu_permissions' => json_encode($next),
            ]);
        }
    }
};

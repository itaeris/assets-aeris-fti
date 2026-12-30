<?php

namespace App\Http\Controllers;

use App\Services\InventoryService;
use App\Support\AppSettings;
use App\Support\AssetCatalog;
use App\Support\OperationsCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function show(Request $request)
    {
        return response()->json([
            ...AppSettings::all(),
            'can_edit' => (bool) $request->user()?->isAdmin(),
        ]);
    }

    public function update(Request $request, InventoryService $inventory)
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Hanya admin yang bisa mengubah pengaturan.');

        $data = $request->validate([
            'default_company' => ['required', 'string', Rule::in(array_keys(AssetCatalog::COMPANIES))],
            'default_location' => ['required', 'string', 'max:80'],
            'default_department' => ['required', 'string', 'max:80'],
            'default_status' => ['required', 'string', 'max:80'],
            'default_condition' => ['required', 'string', 'max:80'],
            'default_part_category' => ['required', 'string', 'max:80'],
            'default_currency' => ['required', 'string', Rule::in(OperationsCatalog::CURRENCIES)],
            'default_payment_method' => ['required', 'string', Rule::in(OperationsCatalog::PAYMENT_METHODS)],
            'warranty_years' => ['required', 'integer', 'min:1', 'max:10'],
            'warranty_alert_days' => ['required', 'integer', 'min:7', 'max:365'],
            'subscription_reminder_days' => ['required', 'array', 'min:1', 'max:5'],
            'subscription_reminder_days.*' => ['integer', 'min:1', 'max:365'],
            'maintenance_days' => ['required', 'integer', 'min:30', 'max:730'],
            'maintenance_days_critical' => ['required', 'integer', 'min:14', 'max:365'],
            'lists' => ['required', 'array'],
            'lists.categories' => ['required', 'array', 'min:1'],
            'lists.statuses' => ['required', 'array', 'min:1'],
            'lists.conditions' => ['required', 'array', 'min:1'],
            'lists.departments' => ['required', 'array', 'min:1'],
            'lists.locations' => ['required', 'array', 'min:1'],
            'lists.part_categories' => ['required', 'array', 'min:1'],
            'lists.processors' => ['nullable', 'array'],
            'lists.processor_types' => ['nullable', 'array'],
            'lists.gpus' => ['nullable', 'array'],
            'lists.gpu_types' => ['nullable', 'array'],
            'lists.rams' => ['nullable', 'array'],
            'lists.storages' => ['nullable', 'array'],
            'lists.handover_reasons' => ['required', 'array', 'min:1'],
            'lists.repair_statuses' => ['required', 'array', 'min:1'],
        ], [
            'default_company.in' => 'Brand harus Aeris atau From This Island.',
            'warranty_years.min' => 'Masa garansi minimal 1 tahun.',
            'warranty_alert_days.min' => 'Pengingat garansi minimal 7 hari.',
            'subscription_reminder_days.required' => 'Isi minimal satu hari pengingat langganan.',
            'lists.categories.min' => 'Kategori aset harus punya minimal satu pilihan.',
            'lists.locations.min' => 'Lokasi harus punya minimal satu pilihan.',
            'lists.departments.min' => 'Divisi harus punya minimal satu pilihan.',
        ]);

        $settings = AppSettings::save($data);
        $inventory->flush();

        return response()->json([
            ...$settings,
            'can_edit' => true,
        ]);
    }

    public function addOption(Request $request, InventoryService $inventory)
    {
        $data = $request->validate([
            'group' => ['required', 'string', Rule::in(AppSettings::LIST_KEYS)],
            'value' => ['required', 'string', 'max:80'],
        ], [
            'value.required' => 'Nilai wajib diisi.',
            'group.in' => 'Daftar pilihan tidak dikenali.',
        ]);

        $settings = AppSettings::addOption($data['group'], $data['value']);
        $inventory->flush();

        return response()->json([
            ...$settings,
            'can_edit' => (bool) $request->user()?->isAdmin(),
        ]);
    }

    public function removeOption(Request $request, InventoryService $inventory)
    {
        $data = $request->validate([
            'group' => ['required', 'string', Rule::in(AppSettings::LIST_KEYS)],
            'value' => ['required', 'string', 'max:80'],
        ], [
            'value.required' => 'Nilai wajib diisi.',
            'group.in' => 'Daftar pilihan tidak dikenali.',
        ]);

        $settings = AppSettings::removeOption($data['group'], $data['value']);
        $inventory->flush();

        return response()->json([
            ...$settings,
            'can_edit' => (bool) $request->user()?->isAdmin(),
        ]);
    }
}

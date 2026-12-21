<?php

namespace App\Http\Requests;

use App\Models\Asset;
use App\Support\AssetCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var Asset|null $asset */
        $asset = $this->route('asset');

        return [
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', Rule::in(AssetCatalog::CATEGORIES)],
            'brand' => ['required', 'string', 'max:64'],
            'specs' => ['nullable', 'string', 'max:500'],
            'processor' => ['nullable', 'string', 'max:120'],
            'ram' => ['nullable', 'string', 'max:64'],
            'storage' => ['nullable', 'string', 'max:64'],
            'barcode' => ['nullable', 'string', 'max:64', Rule::unique('assets', 'barcode')->ignore($asset)],
            'serial' => ['required', 'string', 'max:64', Rule::unique('assets', 'serial')->ignore($asset)],
            'price' => ['required', 'integer', 'min:0'],
            'status' => ['required', Rule::in(AssetCatalog::STATUSES)],
            'condition' => ['required', Rule::in(AssetCatalog::CONDITIONS)],
            'department' => ['required', Rule::in(AssetCatalog::DEPARTMENTS)],
            'assigned_to' => ['nullable', 'string', 'max:120'],
            'location' => ['required', Rule::in(AssetCatalog::LOCATIONS)],
            'purchase_date' => ['required', 'date', 'before_or_equal:today'],
            'warranty_end' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama aset wajib diisi.',
            'brand.required' => 'Merek wajib diisi.',
            'serial.required' => 'Serial number wajib diisi.',
            'serial.unique' => 'Serial number sudah terdaftar.',
            'price.required' => 'Harga beli wajib diisi.',
            'price.integer' => 'Harga beli harus berupa angka.',
            'purchase_date.required' => 'Tanggal beli wajib diisi.',
            'purchase_date.before_or_equal' => 'Tanggal beli tidak boleh di masa depan.',
            'location.required' => 'Lokasi wajib dipilih.',
            'location.in' => 'Lokasi harus Headquarter, Warehouse, atau Store & Area.',
        ];
    }
}

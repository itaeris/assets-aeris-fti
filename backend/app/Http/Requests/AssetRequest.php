<?php

namespace App\Http\Requests;

use App\Models\Asset;
use App\Support\AppSettings;
use App\Support\AssetCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('price') === '' || $this->input('price') === null) {
            $this->merge(['price' => null]);
        }

        if (! filled($this->input('company'))) {
            $this->merge(['company' => AppSettings::get('default_company', 'aeris')]);
        }
    }

    public function rules(): array
    {
        /** @var Asset|null $asset */
        $asset = $this->route('asset');

        return [
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', Rule::in(AppSettings::list('categories'))],
            'brand' => ['required', 'string', 'max:64'],
            'company' => ['nullable', 'string', Rule::in(array_keys(AssetCatalog::COMPANIES))],
            'specs' => ['nullable', 'string', 'max:500'],
            'processor' => ['nullable', 'string', 'max:64'],
            'processor_type' => ['nullable', 'string', 'max:120'],
            'ram' => ['nullable', 'string', 'max:64'],
            'storage' => ['nullable', 'string', 'max:64'],
            'gpu' => ['nullable', 'string', 'max:64'],
            'gpu_type' => ['nullable', 'string', 'max:120'],
            'barcode' => ['nullable', 'string', 'max:64', Rule::unique('assets', 'barcode')->ignore($asset)],
            'serial' => ['required', 'string', 'max:64', Rule::unique('assets', 'serial')->ignore($asset)],
            'price' => ['nullable', 'integer', 'min:0'],
            'status' => ['required', 'string', 'max:64'],
            'condition' => ['required', 'string', 'max:64'],
            'department' => ['required', 'string', 'max:64'],
            'assigned_to' => ['nullable', 'string', 'max:120'],
            'location' => ['required', 'string', 'max:120'],
            'purchase_date' => ['required', 'date', 'before_or_equal:today'],
            'warranty_end' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama aset wajib diisi.',
            'brand.required' => 'Merek wajib diisi.',
            'company.in' => 'Brand harus Aeris atau From This Island.',
            'serial.required' => 'Serial number wajib diisi.',
            'serial.unique' => 'Serial number sudah terdaftar.',
            'price.integer' => 'Harga beli harus berupa angka.',
            'purchase_date.required' => 'Tanggal beli wajib diisi.',
            'purchase_date.before_or_equal' => 'Tanggal beli tidak boleh di masa depan.',
            'location.required' => 'Lokasi wajib dipilih.',
        ];
    }
}

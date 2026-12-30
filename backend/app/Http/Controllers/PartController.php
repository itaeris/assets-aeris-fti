<?php

namespace App\Http\Controllers;

use App\Models\Part;
use App\Services\InventoryService;
use App\Services\OperationsService;
use App\Support\AppSettings;
use App\Support\AssetCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PartController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $location = trim((string) $request->query('location', ''));
        $company = trim((string) $request->query('company', ''));

        $parts = Part::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('serial', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%")
                        ->orWhere('spec', 'like', "%{$search}%")
                        ->orWhere('assigned_to', 'like', "%{$search}%")
                        ->orWhere('company', 'like', "%{$search}%");
                });
            })
            ->when($location !== '', fn ($query) => $query->where('location', $location))
            ->when($company !== '', fn ($query) => $query->where('company', $company))
            ->with('images')
            ->orderBy('name')
            ->get()
            ->map(fn (Part $part) => $this->payload($part));

        return response()->json(['data' => $parts]);
    }

    public function show(string $identifier)
    {
        $part = Part::query()
            ->where(function ($query) use ($identifier) {
                $query->where('serial', $identifier)
                    ->orWhere('code', $identifier)
                    ->orWhere('barcode', $identifier);
                if (ctype_digit($identifier)) {
                    $query->orWhere('id', $identifier);
                }
            })
            ->with(['images', 'printLogs.user'])
            ->firstOrFail();

        return response()->json($this->payload($part));
    }

    public function store(Request $request, OperationsService $operations, InventoryService $inventory)
    {
        $data = $this->validated($request);

        $part = Part::query()->create([
            ...$data,
            'code' => $operations->nextPartCode(),
            'barcode' => $inventory->nextPartBarcode($data['category'], $data['purchase_date'], null, $data['company']),
        ]);

        $inventory->flush();

        return response()->json($this->payload($part->load('images')), 201);
    }

    public function update(Request $request, Part $part, InventoryService $inventory)
    {
        $data = $this->validated($request, $part);

        if ($part->purchase_date?->toDateString() !== $data['purchase_date'] || $part->category !== $data['category'] || ($part->company ?: 'aeris') !== $data['company']) {
            $data['barcode'] = $inventory->nextPartBarcode($data['category'], $data['purchase_date'], $part->id, $data['company']);
        }

        $part->update($data);
        $inventory->flush();

        return response()->json($this->payload($part->fresh()->load('images')));
    }

    public function destroy(Part $part, InventoryService $inventory)
    {
        $part->delete();
        $inventory->flush();

        return response()->json(['message' => 'Part dipindahkan ke Trash Bin.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Part $part = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'serial' => ['required', 'string', 'max:64', Rule::unique('parts', 'serial')->ignore($part)],
            'category' => ['required', 'string', 'max:64'],
            'company' => ['nullable', 'string', Rule::in(array_keys(AssetCatalog::COMPANIES))],
            'spec' => ['nullable', 'string', 'max:150'],
            'quantity' => ['required', 'integer', 'min:0'],
            'location' => ['nullable', Rule::in(AppSettings::list('locations'))],
            'assigned_to' => ['nullable', 'string', 'max:120'],
            'purchase_date' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'purchase_date.required' => 'Tanggal beli wajib diisi.',
            'purchase_date.before_or_equal' => 'Tanggal beli tidak boleh di masa depan.',
        ]);

        $data['assigned_to'] = filled($data['assigned_to'] ?? null) ? $data['assigned_to'] : null;
        $data['company'] = $data['company'] ?? AppSettings::get('default_company', 'aeris');

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Part $part): array
    {
        return [
            ...$part->toArray(),
            'purchase_date' => $part->purchase_date?->toDateString(),
            'images' => $part->relationLoaded('images')
                ? $part->images->map(fn ($image) => [
                    'id' => $image->id,
                    'name' => $image->original_name,
                    'url' => '/parts/'.$part->id.'/images/'.$image->id,
                ])->values()
                : [],
            'print_logs' => $part->relationLoaded('printLogs')
                ? $part->printLogs->take(50)->map(fn ($log) => $log->toLogArray())->values()
                : [],
        ];
    }
}

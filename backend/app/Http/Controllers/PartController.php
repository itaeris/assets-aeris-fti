<?php

namespace App\Http\Controllers;

use App\Models\Part;
use App\Services\InventoryService;
use App\Services\OperationsService;
use App\Support\AssetCatalog;
use App\Support\OperationsCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PartController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        $parts = Part::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('serial', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%")
                        ->orWhere('spec', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $parts]);
    }

    public function store(Request $request, OperationsService $operations, InventoryService $inventory)
    {
        $data = $this->validated($request);

        $part = Part::query()->create([
            ...$data,
            'code' => $operations->nextPartCode(),
        ]);

        $inventory->flush();

        return response()->json($part, 201);
    }

    public function update(Request $request, Part $part, InventoryService $inventory)
    {
        $part->update($this->validated($request, $part));
        $inventory->flush();

        return response()->json($part);
    }

    public function destroy(Part $part, InventoryService $inventory)
    {
        $part->delete();
        $inventory->flush();

        return response()->json(['message' => 'Suku cadang dipindahkan ke Trash Bin.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Part $part = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'serial' => ['required', 'string', 'max:64', Rule::unique('parts', 'serial')->ignore($part)],
            'category' => ['required', Rule::in(OperationsCatalog::PART_CATEGORIES)],
            'spec' => ['nullable', 'string', 'max:150'],
            'quantity' => ['required', 'integer', 'min:0'],
            'location' => ['nullable', Rule::in(AssetCatalog::LOCATIONS)],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
    }
}

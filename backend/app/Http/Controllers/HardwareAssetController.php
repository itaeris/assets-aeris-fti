<?php

namespace App\Http\Controllers;

use App\Http\Resources\AssetResource;
use App\Models\Asset;
use App\Models\Part;
use App\Services\InventoryService;
use App\Services\OperationsService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HardwareAssetController extends Controller
{
    public function index(Request $request, InventoryService $inventory)
    {
        $filters = $request->query();
        unset($filters['placement']);

        $perPage = max(5, min((int) ($filters['per_page'] ?? 10), 100));
        $assets = $inventory->query($filters)
            ->where(function ($query) {
                $query->where('placement', 'assigned')
                    ->orWhere(function ($query) {
                        $query->where('placement', 'repair')
                            ->whereNotNull('assigned_to')
                            ->where('assigned_to', '!=', '');
                    });
            })
            ->paginate($perPage)
            ->withQueryString();

        return AssetResource::collection($assets);
    }

    public function show(string $identifier)
    {
        $asset = Asset::query()
            ->where(function ($query) {
                $query->where('placement', 'assigned')
                    ->orWhere(function ($query) {
                        $query->where('placement', 'repair')
                            ->whereNotNull('assigned_to')
                            ->where('assigned_to', '!=', '');
                    });
            })
            ->where(function ($query) use ($identifier) {
                $query->where('barcode', $identifier)->orWhere('code', $identifier);
                if (ctype_digit($identifier)) {
                    $query->orWhere('id', (int) $identifier);
                }
            })
            ->firstOrFail();

        $asset->load(['activities', 'images', 'printLogs.user']);
        $asset->setRelation(
            'assignedParts',
            filled($asset->assigned_to)
                ? Part::query()->with('images')->where('assigned_to', $asset->assigned_to)->orderBy('name')->get()
                : collect()
        );

        return new AssetResource($asset);
    }

    public function update(Request $request, Asset $asset, OperationsService $operations)
    {
        $data = $request->validate([
            'assigned_to' => ['required', 'string', 'max:120'],
            'department' => ['required', 'string', 'max:64'],
            'location' => ['required', 'string', 'max:120'],
            'condition' => ['required', 'string', 'max:64'],
            'processor' => ['nullable', 'string', 'max:64'],
            'processor_type' => ['nullable', 'string', 'max:120'],
            'ram' => ['nullable', 'string', 'max:64'],
            'storage' => ['nullable', 'string', 'max:64'],
            'gpu' => ['nullable', 'string', 'max:64'],
            'gpu_type' => ['nullable', 'string', 'max:120'],
            'barcode' => ['nullable', 'string', 'max:64', Rule::unique('assets', 'barcode')->ignore($asset)],
        ]);

        return new AssetResource($operations->assignHardware($asset, $data));
    }

    public function updateBarcode(Request $request, Asset $asset, OperationsService $operations)
    {
        $data = $request->validate([
            'barcode' => ['required', 'string', 'max:64', Rule::unique('assets', 'barcode')->ignore($asset)],
        ]);

        return new AssetResource($operations->updateBarcode($asset, $data['barcode']));
    }

    public function destroy(Asset $asset, InventoryService $inventory)
    {
        $asset->delete();
        $inventory->flush();

        return response()->json(['message' => 'Hardware dipindahkan ke Trash Bin.']);
    }
}

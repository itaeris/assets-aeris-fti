<?php

namespace App\Http\Controllers;

use App\Http\Resources\AssetResource;
use App\Models\Asset;
use App\Models\Part;
use App\Services\InventoryService;
use App\Support\InventoryCatalog;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function index(Request $request, string $group, InventoryService $inventory)
    {
        abort_unless(InventoryCatalog::has($group), 404);

        $filters = $request->query();
        $filters['categories'] = InventoryCatalog::categoriesFor($group);
        unset($filters['category']);

        $perPage = max(5, min((int) ($filters['per_page'] ?? 50), 100));
        $assets = $inventory->query($filters)
            ->whereIn('placement', ['stock', 'assigned', 'repair'])
            ->paginate($perPage)
            ->withQueryString();

        return AssetResource::collection($assets);
    }

    public function show(string $identifier)
    {
        $asset = Asset::query()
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
}

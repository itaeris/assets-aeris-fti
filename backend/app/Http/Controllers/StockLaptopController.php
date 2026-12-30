<?php

namespace App\Http\Controllers;

use App\Http\Resources\AssetResource;
use App\Models\Asset;
use App\Services\InventoryService;
use Illuminate\Http\Request;

class StockLaptopController extends Controller
{
    public function index(Request $request, InventoryService $inventory)
    {
        $filters = $request->query();
        $filters['placement'] = 'stock';
        $filters['categories'] = ['Laptop', 'PC Desktop'];

        return AssetResource::collection($inventory->paginate($filters));
    }

    public function show(string $barcode)
    {
        $asset = Asset::query()
            ->where('placement', 'stock')
            ->where(function ($query) use ($barcode) {
                $query->where('barcode', $barcode)->orWhere('code', $barcode);
            })
            ->firstOrFail();

        return new AssetResource($asset->load(['activities', 'images', 'printLogs.user']));
    }

    public function destroy(Asset $asset, InventoryService $inventory)
    {
        abort_unless($asset->placement === 'stock', 422, 'Hanya perangkat di stok yang bisa dihapus dari menu ini.');
        $asset->delete();
        $inventory->flush();

        return response()->json(['message' => 'Laptop dipindahkan ke Trash Bin.']);
    }
}

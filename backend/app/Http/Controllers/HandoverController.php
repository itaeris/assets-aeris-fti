<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Handover;
use App\Services\InventoryService;
use App\Services\OperationsService;
use App\Support\AssetCatalog;
use App\Support\OperationsCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HandoverController extends Controller
{
    public function index()
    {
        return response()->json([
            'data' => Handover::query()->with('asset:id,code,name,category,barcode')->orderByDesc('received_on')->get(),
            'held' => Asset::query()
                ->whereIn('placement', ['assigned', 'rented'])
                ->orderBy('assigned_to')
                ->get(['id', 'code', 'name', 'assigned_to', 'department', 'placement']),
        ]);
    }

    public function store(Request $request, OperationsService $operations)
    {
        $data = $request->validate([
            'asset_id' => ['required', 'exists:assets,id'],
            'employee_name' => ['required', 'string', 'max:120'],
            'department' => ['required', Rule::in(AssetCatalog::DEPARTMENTS)],
            'reason' => ['required', Rule::in(OperationsCatalog::HANDOVER_REASONS)],
            'received_on' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        return response()->json($operations->receiveHandover($data), 201);
    }

    public function toStock(Handover $handover, OperationsService $operations)
    {
        return response()->json($operations->returnHandoverToStock($handover));
    }

    public function destroy(Handover $handover, InventoryService $inventory)
    {
        $handover->delete();
        $inventory->flush();

        return response()->json(['message' => 'Handover dipindahkan ke Trash Bin.']);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Repair;
use App\Services\InventoryService;
use App\Services\OperationsService;
use App\Support\AssetCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RepairController extends Controller
{
    public function index(Request $request)
    {
        $scope = (string) $request->query('scope', 'open');

        $repairs = Repair::query()
            ->with('asset:id,code,name,category,assigned_to,warranty_end,barcode')
            ->when($request->filled('asset_id'), fn ($query) => $query->where('asset_id', $request->integer('asset_id')))
            ->when($scope === 'completed', fn ($query) => $query->where('status', 'completed'))
            ->when($scope === 'open', fn ($query) => $query->whereIn('status', ['in_progress', 'unrepairable']))
            ->orderByDesc($scope === 'completed' ? 'completed_on' : 'started_on')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Repair $repair) => $this->present($repair));

        return response()->json(['data' => $repairs]);
    }

    public function show(Repair $repair)
    {
        abort_unless($repair->status === 'completed', 404);

        return response()->json($this->present($repair->load('asset:id,code,name,category,assigned_to,warranty_end,barcode')));
    }

    public function store(Request $request, OperationsService $operations)
    {
        $data = $request->validate([
            'asset_id' => ['required', 'exists:assets,id'],
            'vendor' => ['required', 'string', 'max:120'],
            'started_on' => ['required', 'date'],
            'estimated_done_on' => ['nullable', 'date'],
            'cost' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', Rule::in(['in_progress', 'unrepairable'])],
            'notes' => ['required', 'string', 'max:255'],
        ], [
            'notes.required' => 'Catatan kerusakan wajib diisi.',
        ]);

        return response()->json($this->present($operations->startRepair($data)), 201);
    }

    public function update(Request $request, Repair $repair, InventoryService $inventory)
    {
        abort_unless($repair->status === 'completed', 422, 'Hanya arsip perbaikan yang sudah selesai yang bisa diedit.');

        $data = $request->validate([
            'vendor' => ['required', 'string', 'max:120'],
            'started_on' => ['required', 'date'],
            'estimated_done_on' => ['nullable', 'date'],
            'completed_on' => ['required', 'date'],
            'paid_on' => ['nullable', 'date'],
            'cost' => ['nullable', 'integer', 'min:0'],
            'notes' => ['required', 'string', 'max:255'],
        ], [
            'notes.required' => 'Catatan kerusakan wajib diisi.',
        ]);

        $repair->update([
            'vendor' => $data['vendor'],
            'started_on' => $data['started_on'],
            'estimated_done_on' => $data['estimated_done_on'] ?? null,
            'completed_on' => $data['completed_on'],
            'paid_on' => $data['paid_on'] ?? null,
            'cost' => $repair->warranty_covered ? 0 : (int) ($data['cost'] ?? $repair->cost),
            'notes' => $data['notes'],
        ]);

        $inventory->flush();

        return response()->json($this->present($repair->fresh('asset')));
    }

    public function complete(Request $request, Repair $repair, OperationsService $operations)
    {
        $data = $request->validate([
            'completed_on' => ['required', 'date'],
            'paid_on' => ['nullable', 'date'],
            'cost' => ['nullable', 'integer', 'min:0'],
            'condition' => ['nullable', Rule::in(AssetCatalog::CONDITIONS)],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        return response()->json($this->present($operations->completeRepair($repair, $data)));
    }

    public function destroy(Repair $repair, InventoryService $inventory)
    {
        $repair->delete();
        $inventory->flush();

        return response()->json(['message' => 'Data perbaikan dipindahkan ke Trash Bin.']);
    }

    private function present(Repair $repair): array
    {
        return [
            'id' => $repair->id,
            'vendor' => $repair->vendor,
            'started_on' => $repair->started_on?->toDateString(),
            'estimated_done_on' => $repair->estimated_done_on?->toDateString(),
            'warranty_covered' => $repair->warranty_covered,
            'cost' => $repair->cost,
            'status' => $repair->status,
            'completed_on' => $repair->completed_on?->toDateString(),
            'paid_on' => $repair->paid_on?->toDateString(),
            'notes' => $repair->notes,
            'asset' => $repair->asset,
        ];
    }
}

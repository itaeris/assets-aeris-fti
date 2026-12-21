<?php

namespace App\Http\Controllers;

use App\Models\PartInstallation;
use App\Services\OperationsService;
use Illuminate\Http\Request;

class PartInstallationController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        $rows = PartInstallation::query()
            ->with(['part:id,code,name,category', 'asset:id,code,name,assigned_to,category'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('installed_by', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%")
                        ->orWhereHas('part', fn ($query) => $query->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('asset', fn ($query) => $query->where('name', 'like', "%{$search}%")->orWhere('assigned_to', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('installed_on')
            ->orderByDesc('id')
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function store(Request $request, OperationsService $operations)
    {
        $data = $request->validate([
            'part_id' => ['required', 'exists:parts,id'],
            'asset_id' => ['required', 'exists:assets,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'installed_on' => ['required', 'date'],
            'installed_by' => ['required', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        return response()->json($operations->installPart($data), 201);
    }

    public function destroy(PartInstallation $partInstallation, OperationsService $operations)
    {
        $operations->deleteInstallation($partInstallation);

        return response()->json(['message' => 'Riwayat dihapus dan stok suku cadang dikembalikan.']);
    }
}

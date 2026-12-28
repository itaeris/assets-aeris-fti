<?php

namespace App\Http\Controllers;

use App\Services\OperationsService;
use App\Support\OperationsCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TrashController extends Controller
{
    public function index(OperationsService $operations)
    {
        return response()->json(['data' => $operations->trash()]);
    }

    public function show(string $type, int $id, OperationsService $operations)
    {
        return response()->json($operations->trashItem($type, $id));
    }

    public function restore(Request $request, OperationsService $operations)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(OperationsCatalog::TRASH_TYPES)],
            'id' => ['required', 'integer'],
        ]);

        $operations->restoreTrash($data['type'], (int) $data['id']);

        return response()->json(['message' => 'Data dikembalikan.']);
    }

    public function restoreMany(Request $request, OperationsService $operations)
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.type' => ['required', Rule::in(OperationsCatalog::TRASH_TYPES)],
            'items.*.id' => ['required', 'integer'],
        ]);

        $restored = $operations->restoreTrashMany($data['items']);

        return response()->json([
            'message' => 'Data dikembalikan.',
            'restored' => $restored,
        ]);
    }

    public function forceDeleteMany(Request $request, OperationsService $operations)
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.type' => ['required', Rule::in(OperationsCatalog::TRASH_TYPES)],
            'items.*.id' => ['required', 'integer'],
        ]);

        $purged = $operations->forceDeleteTrashItems($data['items']);

        return response()->json([
            'message' => 'Data terpilih dihapus permanen.',
            'purged' => $purged,
        ]);
    }

    public function empty(OperationsService $operations)
    {
        $purged = $operations->emptyTrash();

        return response()->json([
            'message' => 'Trash Bin dikosongkan.',
            'purged' => $purged,
        ]);
    }
}

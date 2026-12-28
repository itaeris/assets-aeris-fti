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
}

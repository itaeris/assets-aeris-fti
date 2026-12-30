<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Rental;
use App\Services\InventoryService;
use App\Services\OperationsService;
use App\Support\AppSettings;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RentalController extends Controller
{
    public function index()
    {
        $rentals = Rental::query()
            ->with('asset:id,code,name,category,condition,barcode')
            ->orderByDesc('rented_on')
            ->get();

        return response()->json([
            'data' => $rentals,
            'available' => Asset::query()
                ->where('placement', 'stock')
                ->whereIn('category', ['Laptop', 'PC Desktop'])
                ->orderBy('name')
                ->get(['id', 'code', 'name', 'condition', 'barcode']),
        ]);
    }

    public function store(Request $request, OperationsService $operations)
    {
        $data = $request->validate([
            'asset_id' => ['required', 'exists:assets,id'],
            'borrower' => ['required', 'string', 'max:120'],
            'department' => ['required', Rule::in(AppSettings::list('departments'))],
            'rented_on' => ['required', 'date'],
            'due_on' => ['required', 'date', 'after_or_equal:rented_on'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        return response()->json($operations->startRental($data), 201);
    }

    public function giveBack(Request $request, Rental $rental, OperationsService $operations)
    {
        $data = $request->validate([
            'returned_on' => ['required', 'date'],
            'condition_in' => ['required', Rule::in(AppSettings::list('conditions'))],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        return response()->json($operations->returnRental($rental, $data));
    }

    public function destroy(Rental $rental, InventoryService $inventory)
    {
        $rental->delete();
        $inventory->flush();

        return response()->json(['message' => 'Peminjaman dipindahkan ke Trash Bin.']);
    }
}

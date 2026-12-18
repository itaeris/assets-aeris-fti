<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use Illuminate\Http\Request;

class LoanController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status');

        $loans = Loan::query()
            ->with('asset:id,code,name,category')
            ->when(is_string($status) && $status !== '', fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('borrower', 'like', "%{$search}%")
                        ->orWhere('department', 'like', "%{$search}%")
                        ->orWhere('purpose', 'like', "%{$search}%")
                        ->orWhereHas('asset', function ($query) use ($search) {
                            $query->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByDesc('borrowed_on')
            ->get()
            ->map(fn (Loan $loan) => [
                'id' => $loan->id,
                'borrower' => $loan->borrower,
                'department' => $loan->department,
                'purpose' => $loan->purpose,
                'borrowed_on' => $loan->borrowed_on?->toDateString(),
                'due_on' => $loan->due_on?->toDateString(),
                'returned_on' => $loan->returned_on?->toDateString(),
                'status' => $loan->status,
                'days_left' => $loan->returned_on ? null : $loan->asset?->signedDays($loan->due_on),
                'asset' => $loan->asset,
            ]);

        return response()->json(['data' => $loans]);
    }
}

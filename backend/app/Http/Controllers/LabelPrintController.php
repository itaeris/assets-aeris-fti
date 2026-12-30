<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\LabelPrint;
use App\Models\Part;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class LabelPrintController extends Controller
{
    public function storeForPart(Request $request, Part $part)
    {
        $log = $this->record($request, $part, $part->barcode ?: $part->serial ?: $part->code);

        return response()->json($log->toLogArray(), 201);
    }

    public function storeForAsset(Request $request, Asset $asset)
    {
        $log = $this->record($request, $asset, $asset->barcode ?: $asset->code);

        return response()->json($log->toLogArray(), 201);
    }

    private function record(Request $request, Model $printable, string $code): LabelPrint
    {
        $log = $printable->printLogs()->create([
            'user_id' => $request->user()?->id,
            'code' => $code,
            'printed_at' => now(),
        ]);

        return $log->load('user');
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssetRequest;
use App\Http\Resources\AssetResource;
use App\Models\Asset;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssetController extends Controller
{
    public function __construct(private readonly InventoryService $inventory) {}

    public function meta()
    {
        return response()->json($this->inventory->meta());
    }

    public function dashboard()
    {
        return response()->json($this->inventory->dashboard());
    }

    public function index(Request $request)
    {
        return AssetResource::collection($this->inventory->paginate($request->query()));
    }

    public function show(Asset $asset)
    {
        return new AssetResource($asset->load(['activities', 'images', 'printLogs.user']));
    }

    public function store(AssetRequest $request)
    {
        $asset = $this->inventory->create($request->validated());

        return (new AssetResource($asset->load('images')))->response()->setStatusCode(201);
    }

    public function update(AssetRequest $request, Asset $asset)
    {
        return new AssetResource($this->inventory->update($asset, $request->validated())->load('images'));
    }

    public function export(Request $request): StreamedResponse
    {
        $assets = $this->inventory->query($request->query())->get();
        $filename = 'aset-it-'.today()->toDateString().'.csv';

        return response()->streamDownload(function () use ($assets) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'ID', 'Nama', 'Kategori', 'Merek', 'Serial', 'Status', 'Kondisi',
                'Departemen', 'Pengguna', 'Lokasi', 'Tanggal Beli', 'Harga', 'Garansi s/d', 'Maintenance Terakhir',
            ]);

            foreach ($assets as $asset) {
                fputcsv($out, [
                    $asset->code, $asset->name, $asset->category, $asset->brand, $asset->serial,
                    $asset->status, $asset->condition, $asset->department, $asset->assigned_to,
                    $asset->location, $asset->purchase_date?->toDateString(), $asset->price,
                    $asset->warranty_end?->toDateString(), $asset->last_maintenance?->toDateString(),
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\MenuExportService;
use App\Support\MenuCatalog;
use App\Support\SpreadsheetExport;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function __invoke(Request $request, string $menu, MenuExportService $exports): StreamedResponse
    {
        abort_unless(in_array($menu, MenuCatalog::keys(), true), 404, 'Menu export tidak dikenali.');

        $data = $request->validate([
            'format' => ['required', 'string', Rule::in(['csv', 'xlsx'])],
            'search' => ['nullable', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:16'],
            'view' => ['nullable', 'string', 'max:32'],
        ], [
            'format.required' => 'Format export wajib dipilih.',
            'format.in' => 'Format export harus CSV atau Excel.',
        ]);

        $payload = $exports->build($menu, $data);

        return SpreadsheetExport::download($payload['filename'], $payload['headers'], $payload['rows'], $data['format']);
    }
}

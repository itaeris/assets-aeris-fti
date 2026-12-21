<?php

namespace App\Http\Controllers;

use App\Services\OperationsService;

class OverviewController extends Controller
{
    public function __invoke(OperationsService $operations)
    {
        return response()->json($operations->overview());
    }
}

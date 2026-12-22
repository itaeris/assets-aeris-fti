<?php

namespace App\Http\Controllers;

use App\Services\LarkDirectoryService;
use Throwable;

class LarkUserController extends Controller
{
    public function __invoke(LarkDirectoryService $directory)
    {
        try {
            return response()->json([
                'data' => $directory->users(),
            ]);
        } catch (Throwable) {
            return response()->json([
                'message' => 'Data user Lark sedang tidak tersedia.',
            ], 503);
        }
    }
}

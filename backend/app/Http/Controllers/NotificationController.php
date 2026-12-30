<?php

namespace App\Http\Controllers;

use App\Services\NotificationService;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __invoke(Request $request, NotificationService $notifications)
    {
        return response()->json([
            'data' => $notifications->forUser($request->user()),
        ]);
    }
}

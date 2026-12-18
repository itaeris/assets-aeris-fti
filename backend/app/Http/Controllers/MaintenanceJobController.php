<?php

namespace App\Http\Controllers;

use App\Models\MaintenanceJob;
use Illuminate\Http\Request;

class MaintenanceJobController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status');

        $jobs = MaintenanceJob::query()
            ->with('asset:id,code,name,category')
            ->when(is_string($status) && $status !== '', fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('technician', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%")
                        ->orWhere('kind', 'like', "%{$search}%")
                        ->orWhereHas('asset', function ($query) use ($search) {
                            $query->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%");
                        });
                });
            })
            ->orderBy('scheduled_on')
            ->get()
            ->map(function (MaintenanceJob $job) {
                $days = $job->asset?->signedDays($job->scheduled_on);

                return [
                    'id' => $job->id,
                    'kind' => $job->kind,
                    'scheduled_on' => $job->scheduled_on?->toDateString(),
                    'completed_on' => $job->completed_on?->toDateString(),
                    'status' => $job->status,
                    'technician' => $job->technician,
                    'notes' => $job->notes,
                    'days_late' => $job->status === 'Terlambat' && $days !== null ? abs(min($days, 0)) : 0,
                    'asset' => $job->asset,
                ];
            });

        return response()->json(['data' => $jobs]);
    }
}

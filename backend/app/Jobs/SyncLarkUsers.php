<?php

namespace App\Jobs;

use App\Services\LarkDirectoryService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncLarkUsers implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 600;

    public function handle(LarkDirectoryService $directory): void
    {
        $directory->sync();
    }
}

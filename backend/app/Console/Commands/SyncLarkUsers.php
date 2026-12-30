<?php

namespace App\Console\Commands;

use App\Services\LarkDirectoryService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('lark:sync-users')]
#[Description('Sync Lark directory users into the local database')]
class SyncLarkUsers extends Command
{
    public function handle(LarkDirectoryService $directory): int
    {
        try {
            $count = $directory->sync();
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Synced {$count} Lark user(s).");

        return self::SUCCESS;
    }
}

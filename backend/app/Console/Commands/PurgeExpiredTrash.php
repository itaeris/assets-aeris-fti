<?php

namespace App\Console\Commands;

use App\Services\OperationsService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('trash:purge')]
#[Description('Permanently delete trash items older than 30 days')]
class PurgeExpiredTrash extends Command
{
    public function handle(OperationsService $operations): int
    {
        $purged = $operations->purgeExpiredTrash();
        $this->info("Purged {$purged} expired item(s).");

        return self::SUCCESS;
    }
}

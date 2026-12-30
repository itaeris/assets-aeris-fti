<?php

namespace App\Console\Commands;

use App\Services\OperationsService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('subscriptions:remind')]
#[Description('Send subscription renewal reminders using the days configured in settings')]
class SendSubscriptionReminders extends Command
{
    public function handle(OperationsService $operations): int
    {
        $sent = $operations->sendDueReminders();
        $this->info("Sent {$sent} reminder(s).");

        return self::SUCCESS;
    }
}

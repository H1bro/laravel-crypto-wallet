<?php

namespace App\Infrastructure\Events\Listeners;

use App\Domain\Transfer\Events\TransferCompleted;
use App\Infrastructure\Jobs\SendTransferNotificationJob;

class DispatchTransferNotificationListener
{
    public function handle(TransferCompleted $event): void
    {
        SendTransferNotificationJob::dispatch($event);
    }
}

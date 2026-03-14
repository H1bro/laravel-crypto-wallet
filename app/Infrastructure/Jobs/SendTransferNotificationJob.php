<?php

namespace App\Infrastructure\Jobs;

use App\Domain\Transfer\Events\TransferCompleted;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendTransferNotificationJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(private readonly TransferCompleted $event)
    {
    }

    public function handle(): void
    {
        Log::info('Transfer completed notification queued.', [
            'transfer_id' => $this->event->transferId,
            'from_wallet_id' => $this->event->fromWalletId,
            'to_wallet_id' => $this->event->toWalletId,
            'amount' => $this->event->amount,
            'asset' => $this->event->asset,
        ]);
    }
}

<?php

namespace App\Jobs;

use App\Models\BlockchainDeposit;
use App\Services\DepositService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ConfirmDepositJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(private readonly ?int $depositId = null)
    {
    }

    public function handle(DepositService $depositService): void
    {
        $query = BlockchainDeposit::query()->where('status', 'pending');

        if ($this->depositId !== null) {
            $query->where('id', $this->depositId);
        }

        $query->orderBy('id')->chunkById(200, function ($deposits) use ($depositService): void {
            foreach ($deposits as $deposit) {
                $depositService->tryConfirm($deposit);
            }
        });
    }
}

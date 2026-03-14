<?php

namespace App\Infrastructure\Jobs;

use App\Application\Contracts\EventBus;
use App\Domain\Outbox\OutboxEvent;
use App\Domain\Outbox\OutboxRepository;
use App\Domain\Transfer\Events\TransferCompleted;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class PublishOutboxEventsJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function handle(OutboxRepository $outboxRepository, EventBus $eventBus): void
    {
        $events = $outboxRepository->fetchPending(200);

        foreach ($events as $event) {
            try {
                $eventBus->publish($this->restoreEvent($event));
                $outboxRepository->markProcessed((int) $event->id());
            } catch (Throwable) {
                $outboxRepository->markFailed((int) $event->id());
            }
        }
    }

    private function restoreEvent(OutboxEvent $outboxEvent): object
    {
        $payload = $outboxEvent->payload();

        if ($outboxEvent->eventType() === TransferCompleted::class) {
            return new TransferCompleted(
                transferId: (int) $payload['transfer_id'],
                fromWalletId: (int) $payload['from_wallet_id'],
                toWalletId: (int) $payload['to_wallet_id'],
                amount: (int) $payload['amount'],
                asset: (string) $payload['asset'],
            );
        }

        return (object) [
            'event_type' => $outboxEvent->eventType(),
            'payload' => $payload,
        ];
    }
}

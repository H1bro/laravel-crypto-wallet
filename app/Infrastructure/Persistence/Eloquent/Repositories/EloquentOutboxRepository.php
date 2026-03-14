<?php

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Domain\Outbox\OutboxEvent;
use App\Domain\Outbox\OutboxRepository;
use App\Infrastructure\Persistence\Eloquent\Models\OutboxEventModel;
use DateTimeImmutable;

class EloquentOutboxRepository implements OutboxRepository
{
    public function append(string $eventType, array $payload): OutboxEvent
    {
        $model = OutboxEventModel::query()->create([
            'event_type' => $eventType,
            'payload' => $payload,
            'status' => 'pending',
        ]);

        return $this->toDomain($model);
    }

    public function fetchPending(int $limit = 100): array
    {
        $models = OutboxEventModel::query()
            ->where('status', 'pending')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $events = [];
        foreach ($models as $model) {
            $events[] = $this->toDomain($model);
        }

        return $events;
    }

    public function markProcessed(int $id): void
    {
        OutboxEventModel::query()
            ->where('id', $id)
            ->update([
                'status' => 'processed',
                'processed_at' => now(),
            ]);
    }

    public function markFailed(int $id): void
    {
        OutboxEventModel::query()
            ->where('id', $id)
            ->update([
                'status' => 'failed',
            ]);
    }

    private function toDomain(OutboxEventModel $model): OutboxEvent
    {
        return new OutboxEvent(
            id: (int) $model->id,
            eventType: (string) $model->event_type,
            payload: is_array($model->payload) ? $model->payload : [],
            status: (string) $model->status,
            createdAt: new DateTimeImmutable((string) $model->created_at),
            processedAt: $model->processed_at === null ? null : new DateTimeImmutable((string) $model->processed_at),
        );
    }
}

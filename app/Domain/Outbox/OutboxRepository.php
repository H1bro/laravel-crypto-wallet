<?php

namespace App\Domain\Outbox;

interface OutboxRepository
{
    public function append(string $eventType, array $payload): OutboxEvent;

    /** @return array<int, OutboxEvent> */
    public function fetchPending(int $limit = 100): array;

    public function markProcessed(int $id): void;

    public function markFailed(int $id): void;
}

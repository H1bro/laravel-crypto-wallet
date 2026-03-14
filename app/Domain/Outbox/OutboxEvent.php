<?php

namespace App\Domain\Outbox;

use DateTimeImmutable;

final class OutboxEvent
{
    public function __construct(
        private readonly ?int $id,
        private readonly string $eventType,
        private readonly array $payload,
        private readonly string $status,
        private readonly DateTimeImmutable $createdAt,
        private readonly ?DateTimeImmutable $processedAt = null,
    ) {
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function eventType(): string
    {
        return $this->eventType;
    }

    public function payload(): array
    {
        return $this->payload;
    }

    public function status(): string
    {
        return $this->status;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function processedAt(): ?DateTimeImmutable
    {
        return $this->processedAt;
    }
}

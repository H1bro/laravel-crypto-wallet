<?php

namespace App\Domain\Ledger;

use App\Domain\Wallet\Exceptions\InvalidWalletOperation;
use DateTimeImmutable;

final class LedgerEntry
{
    public function __construct(
        private readonly ?int $id,
        private readonly int $walletId,
        private readonly int $amount,
        private readonly string $direction,
        private readonly string $type,
        private readonly int $referenceId,
        private readonly DateTimeImmutable $createdAt,
        private readonly ?string $idempotencyKey = null,
    ) {
        if ($this->walletId <= 0) {
            throw new InvalidWalletOperation('Wallet id must be positive.');
        }

        if ($this->amount <= 0) {
            throw new InvalidWalletOperation('Ledger amount must be positive.');
        }

        if (!in_array($this->direction, ['debit', 'credit'], true)) {
            throw new InvalidWalletOperation('Ledger direction must be debit or credit.');
        }

        if (!in_array($this->type, ['transfer', 'deposit', 'withdrawal'], true)) {
            throw new InvalidWalletOperation('Ledger type must be transfer, deposit or withdrawal.');
        }

        if ($this->referenceId <= 0) {
            throw new InvalidWalletOperation('Ledger reference id must be positive.');
        }
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function walletId(): int
    {
        return $this->walletId;
    }

    public function amount(): int
    {
        return $this->amount;
    }

    public function direction(): string
    {
        return $this->direction;
    }

    public function type(): string
    {
        return $this->type;
    }

    public function referenceId(): int
    {
        return $this->referenceId;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function idempotencyKey(): ?string
    {
        return $this->idempotencyKey;
    }
}

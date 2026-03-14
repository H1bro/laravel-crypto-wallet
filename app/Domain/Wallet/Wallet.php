<?php

namespace App\Domain\Wallet;

use App\Domain\Wallet\Events\WalletCredited;
use App\Domain\Wallet\Events\WalletDebited;
use App\Domain\Wallet\Exceptions\InsufficientFunds;
use App\Domain\Wallet\Exceptions\InvalidWalletOperation;

final class Wallet
{
    /** @var array<int, object> */
    private array $events = [];

    public function __construct(
        private readonly int $id,
        private readonly int $userId,
        private readonly string $asset,
        private int $balance,
        private int $reserved,
    ) {
    }

    public function id(): int
    {
        return $this->id;
    }

    public function userId(): int
    {
        return $this->userId;
    }

    public function asset(): string
    {
        return $this->asset;
    }

    public function balance(): int
    {
        return $this->balance;
    }

    public function reserved(): int
    {
        return $this->reserved;
    }

    public function available(): int
    {
        return $this->balance - $this->reserved;
    }

    public function credit(int $amount): void
    {
        if ($amount <= 0) {
            throw new InvalidWalletOperation('Credit amount must be positive.');
        }

        $this->balance += $amount;
        $this->recordEvent(new WalletCredited($this->id, $amount));
    }

    public function debitAvailable(int $amount): void
    {
        if ($amount <= 0) {
            throw new InvalidWalletOperation('Debit amount must be positive.');
        }

        if ($this->available() < $amount) {
            throw new InsufficientFunds();
        }

        $this->balance -= $amount;
        $this->recordEvent(new WalletDebited($this->id, $amount));
    }

    private function recordEvent(object $event): void
    {
        $this->events[] = $event;
    }

    /**
     * @return array<int, object>
     */
    public function releaseEvents(): array
    {
        $released = $this->events;
        $this->events = [];

        return $released;
    }
}

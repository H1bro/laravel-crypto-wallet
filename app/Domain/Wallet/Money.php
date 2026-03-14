<?php

namespace App\Domain\Wallet;

use App\Domain\Wallet\Exceptions\CurrencyMismatch;
use App\Domain\Wallet\Exceptions\InvalidWalletOperation;

final class Money
{
    public function __construct(
        private readonly int $amount,
        private readonly string $asset,
    ) {
        if ($this->amount < 0) {
            throw new InvalidWalletOperation('Money amount cannot be negative.');
        }
    }

    public function amount(): int
    {
        return $this->amount;
    }

    public function asset(): string
    {
        return $this->asset;
    }

    public function add(self $other): self
    {
        $this->assertSameAsset($other);

        return new self($this->amount + $other->amount, $this->asset);
    }

    public function subtract(self $other): self
    {
        $this->assertSameAsset($other);

        if ($other->amount > $this->amount) {
            throw new InvalidWalletOperation('Insufficient amount.');
        }

        return new self($this->amount - $other->amount, $this->asset);
    }

    private function assertSameAsset(self $other): void
    {
        if ($this->asset !== $other->asset) {
            throw new CurrencyMismatch();
        }
    }
}

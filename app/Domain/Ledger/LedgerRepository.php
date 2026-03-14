<?php

namespace App\Domain\Ledger;

interface LedgerRepository
{
    public function append(LedgerEntry $entry): LedgerEntry;

    public function sumSignedByWallet(int $walletId): int;

    public function sumByTypeAndDirection(string $type, string $direction): int;

    public function lastLedgerIdForWallet(int $walletId): ?int;
}

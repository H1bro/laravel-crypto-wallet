<?php

namespace App\Domain\Ledger;

use App\Domain\Ledger\Exceptions\LedgerInvariantViolation;
use App\Domain\Transfer\TransferId;
use App\Domain\Wallet\Money;
use App\Domain\Wallet\Wallet;
use DateTimeImmutable;

final class LedgerService
{
    public function __construct(private readonly LedgerRepository $ledgerRepository)
    {
    }

    public function appendDebit(
        int $walletId,
        Money $amount,
        string $type,
        int $referenceId,
        ?string $idempotencyKey = null
    ): LedgerEntry {
        return $this->ledgerRepository->append(new LedgerEntry(
            id: null,
            walletId: $walletId,
            amount: $amount->amount(),
            direction: 'debit',
            type: $type,
            referenceId: $referenceId,
            createdAt: new DateTimeImmutable(),
            idempotencyKey: $idempotencyKey,
        ));
    }

    public function appendCredit(
        int $walletId,
        Money $amount,
        string $type,
        int $referenceId,
        ?string $idempotencyKey = null
    ): LedgerEntry {
        return $this->ledgerRepository->append(new LedgerEntry(
            id: null,
            walletId: $walletId,
            amount: $amount->amount(),
            direction: 'credit',
            type: $type,
            referenceId: $referenceId,
            createdAt: new DateTimeImmutable(),
            idempotencyKey: $idempotencyKey,
        ));
    }

    public function appendTransferEntries(
        Wallet $from,
        Wallet $to,
        Money $amount,
        TransferId $transferId,
        ?string $idempotencyKey = null
    ): void {
        if ($from->asset() !== $to->asset() || $from->asset() !== $amount->asset()) {
            throw new LedgerInvariantViolation('Transfer entries must use the same asset.');
        }

        $debitEntry = $this->appendDebit(
            walletId: $from->id(),
            amount: $amount,
            type: 'transfer',
            referenceId: $transferId->toInt(),
            idempotencyKey: $idempotencyKey === null ? null : sprintf('transfer:debit:%s', $idempotencyKey),
        );

        $creditEntry = $this->appendCredit(
            walletId: $to->id(),
            amount: $amount,
            type: 'transfer',
            referenceId: $transferId->toInt(),
            idempotencyKey: $idempotencyKey === null ? null : sprintf('transfer:credit:%s', $idempotencyKey),
        );

        if ($debitEntry->amount() !== $creditEntry->amount()) {
            throw new LedgerInvariantViolation('Double-entry invariant violated: debit and credit amounts differ.');
        }
    }
}

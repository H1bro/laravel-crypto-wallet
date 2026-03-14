<?php

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Domain\Ledger\LedgerEntry;
use App\Domain\Ledger\LedgerRepository;
use App\Models\WalletLedgerEntry as WalletLedgerEntryModel;
use DateTimeImmutable;

class EloquentLedgerRepository implements LedgerRepository
{
    public function append(LedgerEntry $entry): LedgerEntry
    {
        $model = WalletLedgerEntryModel::query()->create([
            'wallet_id' => $entry->walletId(),
            'direction' => $entry->direction(),
            'type' => $entry->type(),
            'status' => 'completed',
            'amount' => $entry->amount(),
            'reference_type' => $entry->type(),
            'reference_id' => $entry->referenceId(),
            'idempotency_key' => $entry->idempotencyKey(),
            'meta' => null,
            'occurred_at' => $entry->createdAt()->format('Y-m-d H:i:s'),
        ]);

        return new LedgerEntry(
            id: (int) $model->id,
            walletId: (int) $model->wallet_id,
            amount: (int) $model->amount,
            direction: (string) $model->direction,
            type: (string) $model->type,
            referenceId: (int) $model->reference_id,
            createdAt: new DateTimeImmutable((string) $model->created_at),
            idempotencyKey: $model->idempotency_key === null ? null : (string) $model->idempotency_key,
        );
    }

    public function sumSignedByWallet(int $walletId): int
    {
        $credit = (int) WalletLedgerEntryModel::query()
            ->where('wallet_id', $walletId)
            ->where('direction', 'credit')
            ->sum('amount');

        $debit = (int) WalletLedgerEntryModel::query()
            ->where('wallet_id', $walletId)
            ->where('direction', 'debit')
            ->sum('amount');

        return $credit - $debit;
    }

    public function sumByTypeAndDirection(string $type, string $direction): int
    {
        return (int) WalletLedgerEntryModel::query()
            ->where('type', $type)
            ->where('direction', $direction)
            ->sum('amount');
    }

    public function lastLedgerIdForWallet(int $walletId): ?int
    {
        $id = WalletLedgerEntryModel::query()
            ->where('wallet_id', $walletId)
            ->max('id');

        return $id === null ? null : (int) $id;
    }
}

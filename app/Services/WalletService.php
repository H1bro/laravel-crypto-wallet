<?php

namespace App\Services;

use App\Exceptions\InsufficientFundsException;
use App\Models\Wallet;
use App\Models\WalletLedgerEntry;
use Illuminate\Support\Facades\DB;

class WalletService
{
    public function credit(
        int $walletId,
        int $amount,
        string $idempotencyKey,
        ?string $referenceType = null,
        ?int $referenceId = null,
        array $meta = []
    ): WalletLedgerEntry {
        return DB::transaction(function () use ($walletId, $amount, $idempotencyKey, $referenceType, $referenceId, $meta): WalletLedgerEntry {
            $wallet = Wallet::query()->lockForUpdate()->findOrFail($walletId);

            $existing = WalletLedgerEntry::query()
                ->where('wallet_id', $wallet->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $wallet->increment('balance', $amount);

            return WalletLedgerEntry::query()->create([
                'wallet_id' => $wallet->id,
                'type' => 'credit',
                'status' => 'completed',
                'amount' => $amount,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'idempotency_key' => $idempotencyKey,
                'meta' => $meta,
                'occurred_at' => now(),
            ]);
        });
    }

    public function hold(
        int $walletId,
        int $amount,
        string $idempotencyKey,
        ?string $referenceType = null,
        ?int $referenceId = null,
        array $meta = []
    ): WalletLedgerEntry {
        return DB::transaction(function () use ($walletId, $amount, $idempotencyKey, $referenceType, $referenceId, $meta): WalletLedgerEntry {
            $wallet = Wallet::query()->lockForUpdate()->findOrFail($walletId);
            $existing = WalletLedgerEntry::query()
                ->where('wallet_id', $wallet->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            if (($wallet->balance - $wallet->reserved) < $amount) {
                throw new InsufficientFundsException('Insufficient available balance.');
            }

            $wallet->increment('reserved', $amount);

            return WalletLedgerEntry::query()->create([
                'wallet_id' => $wallet->id,
                'type' => 'hold',
                'status' => 'completed',
                'amount' => $amount,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'idempotency_key' => $idempotencyKey,
                'meta' => $meta,
                'occurred_at' => now(),
            ]);
        });
    }

    public function release(
        int $walletId,
        int $amount,
        string $idempotencyKey,
        ?string $referenceType = null,
        ?int $referenceId = null,
        array $meta = []
    ): WalletLedgerEntry {
        return DB::transaction(function () use ($walletId, $amount, $idempotencyKey, $referenceType, $referenceId, $meta): WalletLedgerEntry {
            $wallet = Wallet::query()->lockForUpdate()->findOrFail($walletId);
            $existing = WalletLedgerEntry::query()
                ->where('wallet_id', $wallet->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $releaseAmount = min($wallet->reserved, $amount);
            $wallet->decrement('reserved', $releaseAmount);

            return WalletLedgerEntry::query()->create([
                'wallet_id' => $wallet->id,
                'type' => 'release',
                'status' => 'completed',
                'amount' => $releaseAmount,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'idempotency_key' => $idempotencyKey,
                'meta' => $meta,
                'occurred_at' => now(),
            ]);
        });
    }

    public function debitFromReserved(
        int $walletId,
        int $amount,
        string $idempotencyKey,
        ?string $referenceType = null,
        ?int $referenceId = null,
        array $meta = []
    ): WalletLedgerEntry {
        return DB::transaction(function () use ($walletId, $amount, $idempotencyKey, $referenceType, $referenceId, $meta): WalletLedgerEntry {
            $wallet = Wallet::query()->lockForUpdate()->findOrFail($walletId);
            $existing = WalletLedgerEntry::query()
                ->where('wallet_id', $wallet->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            if ($wallet->reserved < $amount) {
                throw new InsufficientFundsException('Reserved balance is lower than requested debit.');
            }

            $wallet->decrement('reserved', $amount);
            $wallet->decrement('balance', $amount);

            return WalletLedgerEntry::query()->create([
                'wallet_id' => $wallet->id,
                'type' => 'debit',
                'status' => 'completed',
                'amount' => $amount,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'idempotency_key' => $idempotencyKey,
                'meta' => $meta,
                'occurred_at' => now(),
            ]);
        });
    }
}

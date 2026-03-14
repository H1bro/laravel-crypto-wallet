<?php

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Domain\Transfer\Transfer;
use App\Domain\Transfer\TransferRepository;
use App\Infrastructure\Persistence\Eloquent\Models\TransferModel;
use DateTimeImmutable;

class EloquentTransferRepository implements TransferRepository
{
    public function create(
        int $fromWalletId,
        int $toWalletId,
        int $amount,
        string $asset,
        string $idempotencyKey
    ): Transfer {
        $model = TransferModel::query()->create([
            'from_wallet_id' => $fromWalletId,
            'to_wallet_id' => $toWalletId,
            'amount' => $amount,
            'asset' => $asset,
            'status' => 'completed',
            'idempotency_key' => $idempotencyKey,
        ]);

        return $this->toDomain($model);
    }

    public function findByIdempotencyKey(string $idempotencyKey): ?Transfer
    {
        $model = TransferModel::query()->where('idempotency_key', $idempotencyKey)->first();

        return $model === null ? null : $this->toDomain($model);
    }

    public function countOutgoingSince(int $walletId, DateTimeImmutable $since): int
    {
        return (int) TransferModel::query()
            ->where('from_wallet_id', $walletId)
            ->where('created_at', '>=', $since->format('Y-m-d H:i:s'))
            ->count();
    }

    public function sumOutgoingAmountSince(int $walletId, DateTimeImmutable $since): int
    {
        return (int) TransferModel::query()
            ->where('from_wallet_id', $walletId)
            ->where('created_at', '>=', $since->format('Y-m-d H:i:s'))
            ->sum('amount');
    }

    private function toDomain(TransferModel $model): Transfer
    {
        return new Transfer(
            id: (int) $model->id,
            fromWalletId: (int) $model->from_wallet_id,
            toWalletId: (int) $model->to_wallet_id,
            amount: (int) $model->amount,
            asset: (string) $model->asset,
            status: (string) $model->status,
            idempotencyKey: (string) $model->idempotency_key,
        );
    }
}

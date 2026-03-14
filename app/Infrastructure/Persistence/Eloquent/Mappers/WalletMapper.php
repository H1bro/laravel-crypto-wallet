<?php

namespace App\Infrastructure\Persistence\Eloquent\Mappers;

use App\Domain\Wallet\Wallet;
use App\Models\Wallet as WalletModel;

final class WalletMapper
{
    public function toDomain(WalletModel $model): Wallet
    {
        return new Wallet(
            id: (int) $model->id,
            userId: (int) $model->user_id,
            asset: (string) $model->asset,
            balance: (int) $model->balance,
            reserved: (int) $model->reserved,
        );
    }

    public function toPersistence(Wallet $wallet, WalletModel $model): WalletModel
    {
        $model->balance = $wallet->balance();
        $model->reserved = $wallet->reserved();

        return $model;
    }
}

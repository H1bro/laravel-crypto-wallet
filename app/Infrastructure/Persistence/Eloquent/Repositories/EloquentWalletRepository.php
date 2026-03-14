<?php

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Domain\Wallet\Wallet;
use App\Domain\Wallet\WalletRepository;
use App\Infrastructure\Persistence\Eloquent\Mappers\WalletMapper;
use App\Models\Wallet as WalletModel;

class EloquentWalletRepository implements WalletRepository
{
    public function __construct(private readonly WalletMapper $mapper)
    {
    }

    public function getById(int $walletId): Wallet
    {
        $model = WalletModel::query()->findOrFail($walletId);

        return $this->mapper->toDomain($model);
    }

    public function getByIdForUpdate(int $walletId): Wallet
    {
        $model = WalletModel::query()->lockForUpdate()->findOrFail($walletId);

        return $this->mapper->toDomain($model);
    }

    public function save(Wallet $wallet): void
    {
        $model = WalletModel::query()->findOrFail($wallet->id());
        $this->mapper->toPersistence($wallet, $model);
        $model->save();
    }
}

<?php

namespace App\Domain\Wallet;

interface WalletRepository
{
    public function getById(int $walletId): Wallet;

    public function getByIdForUpdate(int $walletId): Wallet;

    public function save(Wallet $wallet): void;
}

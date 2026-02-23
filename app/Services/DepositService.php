<?php

namespace App\Services;

use App\Models\BlockchainDeposit;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;

class DepositService
{
    public function __construct(private readonly WalletService $walletService)
    {
    }

    /**
     * @param array{
     *  user_id:int,
     *  asset:string,
     *  tx_hash:string,
     *  address:string,
     *  amount:int,
     *  confirmations:int,
     *  min_confirmations?:int,
     *  payload?:array
     * } $data
     */
    public function ingest(array $data): BlockchainDeposit
    {
        return DB::transaction(function () use ($data): BlockchainDeposit {
            $wallet = Wallet::query()->firstOrCreate(
                ['user_id' => $data['user_id'], 'asset' => $data['asset']],
                ['balance' => 0, 'reserved' => 0]
            );

            $deposit = BlockchainDeposit::query()->updateOrCreate(
                [
                    'tx_hash' => $data['tx_hash'],
                    'address' => $data['address'],
                ],
                [
                    'wallet_id' => $wallet->id,
                    'user_id' => $wallet->user_id,
                    'amount' => $data['amount'],
                    'confirmations' => $data['confirmations'],
                    'min_confirmations' => $data['min_confirmations'] ?? 6,
                    'status' => 'pending',
                    'payload' => $data['payload'] ?? null,
                ]
            );

            $this->tryConfirm($deposit);

            return $deposit->refresh();
        });
    }

    public function tryConfirm(BlockchainDeposit $deposit): BlockchainDeposit
    {
        if (!$deposit->isConfirmable()) {
            return $deposit;
        }

        $idempotencyKey = sprintf('deposit:%s:%s', $deposit->tx_hash, $deposit->address);

        $this->walletService->credit(
            walletId: $deposit->wallet_id,
            amount: $deposit->amount,
            idempotencyKey: $idempotencyKey,
            referenceType: BlockchainDeposit::class,
            referenceId: $deposit->id,
            meta: ['tx_hash' => $deposit->tx_hash]
        );

        $deposit->status = 'confirmed';
        $deposit->credited_at = now();
        $deposit->save();

        return $deposit;
    }
}

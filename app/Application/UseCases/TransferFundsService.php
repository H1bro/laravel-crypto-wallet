<?php

namespace App\Application\UseCases;

use App\Application\Contracts\EventBus;
use App\Application\Contracts\IdempotencyStore;
use App\Application\Contracts\TransactionManager;
use App\Application\DTO\TransferFundsInput;
use App\Application\DTO\TransferFundsResult;
use App\Domain\Transfer\Events\TransferCompleted;
use App\Domain\Transfer\TransferRepository;
use App\Domain\Wallet\Exceptions\CurrencyMismatch;
use App\Domain\Wallet\Exceptions\InvalidWalletOperation;
use App\Domain\Wallet\WalletLedgerRepository;
use App\Domain\Wallet\WalletRepository;
use Illuminate\Database\QueryException;

final class TransferFundsService
{
    public function __construct(
        private readonly TransactionManager $transactionManager,
        private readonly WalletRepository $walletRepository,
        private readonly WalletLedgerRepository $walletLedgerRepository,
        private readonly TransferRepository $transferRepository,
        private readonly IdempotencyStore $idempotencyStore,
        private readonly EventBus $eventBus,
    ) {
    }

    public function handle(TransferFundsInput $input): TransferFundsResult
    {
        $existing = $this->findExistingResult($input->idempotencyKey);
        if ($existing !== null) {
            return $existing;
        }

        try {
            /** @var TransferFundsResult $result */
            $result = $this->transactionManager->run(function () use ($input): TransferFundsResult {
                if ($input->amount <= 0) {
                    throw new InvalidWalletOperation('Transfer amount must be positive.');
                }

                if ($input->fromWalletId === $input->toWalletId) {
                    throw new InvalidWalletOperation('Transfer to the same wallet is not allowed.');
                }

                $walletIds = [$input->fromWalletId, $input->toWalletId];
                sort($walletIds);

                $walletA = $this->walletRepository->getByIdForUpdate($walletIds[0]);
                $walletB = $this->walletRepository->getByIdForUpdate($walletIds[1]);

                $existingInsideTx = $this->findExistingResult($input->idempotencyKey);
                if ($existingInsideTx !== null) {
                    return $existingInsideTx;
                }

                $fromWallet = $walletA->id() === $input->fromWalletId ? $walletA : $walletB;
                $toWallet = $walletA->id() === $input->toWalletId ? $walletA : $walletB;

                if ($fromWallet->asset() !== $toWallet->asset()) {
                    throw new CurrencyMismatch();
                }

                $fromWallet->debitAvailable($input->amount);
                $toWallet->credit($input->amount);

                $this->walletRepository->save($fromWallet);
                $this->walletRepository->save($toWallet);

                $transfer = $this->transferRepository->create(
                    fromWalletId: $fromWallet->id(),
                    toWalletId: $toWallet->id(),
                    amount: $input->amount,
                    asset: $fromWallet->asset(),
                    idempotencyKey: $input->idempotencyKey,
                );

                $debitAmount = $input->amount;
                $creditAmount = $input->amount;

                if ($debitAmount !== $creditAmount) {
                    throw new InvalidWalletOperation('Transfer ledger entries are unbalanced.');
                }

                $this->walletLedgerRepository->append(
                    walletId: $fromWallet->id(),
                    direction: 'debit',
                    type: 'transfer',
                    amount: $debitAmount,
                    idempotencyKey: sprintf('transfer:debit:%s', $input->idempotencyKey),
                    referenceType: 'transfer',
                    referenceId: $transfer->id(),
                    meta: [
                        'counterparty_wallet_id' => $toWallet->id(),
                    ]
                );

                $this->walletLedgerRepository->append(
                    walletId: $toWallet->id(),
                    direction: 'credit',
                    type: 'transfer',
                    amount: $creditAmount,
                    idempotencyKey: sprintf('transfer:credit:%s', $input->idempotencyKey),
                    referenceType: 'transfer',
                    referenceId: $transfer->id(),
                    meta: [
                        'counterparty_wallet_id' => $fromWallet->id(),
                    ]
                );

                $result = new TransferFundsResult(
                    transferId: $transfer->id(),
                    status: $transfer->status(),
                );

                $this->idempotencyStore->store($input->idempotencyKey, $result->toArray());

                $this->eventBus->publish(
                    ...$fromWallet->releaseEvents(),
                    ...$toWallet->releaseEvents(),
                    new TransferCompleted(
                        transferId: $transfer->id(),
                        fromWalletId: $fromWallet->id(),
                        toWalletId: $toWallet->id(),
                        amount: $input->amount,
                        asset: $fromWallet->asset(),
                    )
                );

                return $result;
            });
        } catch (QueryException $exception) {
            if ((string) $exception->getCode() !== '23000') {
                throw $exception;
            }

            $existingAfterConflict = $this->findExistingResult($input->idempotencyKey);
            if ($existingAfterConflict === null) {
                throw $exception;
            }

            return $existingAfterConflict;
        }

        return $result;
    }

    private function findExistingResult(string $idempotencyKey): ?TransferFundsResult
    {
        $existing = $this->idempotencyStore->find($idempotencyKey);
        if (!is_array($existing)) {
            return null;
        }

        $existingTransferId = (int) ($existing['transfer_id'] ?? 0);
        if ($existingTransferId === 0) {
            $existingTransfer = $this->transferRepository->findByIdempotencyKey($idempotencyKey);
            $existingTransferId = $existingTransfer?->id() ?? 0;
        }

        return new TransferFundsResult(
            transferId: $existingTransferId,
            status: (string) ($existing['status'] ?? 'completed'),
        );
    }
}

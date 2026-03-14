<?php

namespace App\Application\UseCases;

use App\Application\Contracts\IdempotencyStore;
use App\Application\Contracts\RequestHasher;
use App\Application\Contracts\TransactionManager;
use App\Application\DTO\TransferFundsInput;
use App\Application\DTO\TransferFundsResult;
use App\Domain\Ledger\LedgerService;
use App\Domain\Locking\WalletLockService;
use App\Domain\Outbox\OutboxRepository;
use App\Domain\Risk\VelocityLimitService;
use App\Domain\Transfer\Events\TransferCompleted;
use App\Domain\Transfer\TransferId;
use App\Domain\Transfer\TransferRepository;
use App\Domain\Wallet\Exceptions\CurrencyMismatch;
use App\Domain\Wallet\Exceptions\InvalidWalletOperation;
use App\Domain\Wallet\Money;
use App\Domain\Wallet\WalletRepository;
use Illuminate\Database\QueryException;

final class TransferFundsService
{
    public function __construct(
        private readonly TransactionManager $transactionManager,
        private readonly WalletLockService $walletLockService,
        private readonly WalletRepository $walletRepository,
        private readonly LedgerService $ledgerService,
        private readonly VelocityLimitService $velocityLimitService,
        private readonly OutboxRepository $outboxRepository,
        private readonly TransferRepository $transferRepository,
        private readonly IdempotencyStore $idempotencyStore,
        private readonly RequestHasher $requestHasher,
    ) {
    }

    public function handle(TransferFundsInput $input): TransferFundsResult
    {
        $requestHash = $this->requestHasher->hash($input->toRequestPayload());
        $existing = $this->findExistingResult($input->idempotencyKey, $requestHash);
        if ($existing !== null) {
            return $existing;
        }

        try {
            /** @var TransferFundsResult $result */
            $result = $this->walletLockService->withWalletLocks(
                [$input->fromWalletId, $input->toWalletId],
                function () use ($input, $requestHash): TransferFundsResult {
                    /** @var TransferFundsResult $result */
                    $result = $this->transactionManager->run(function () use ($input, $requestHash): TransferFundsResult {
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

                        $existingInsideTx = $this->findExistingResult($input->idempotencyKey, $requestHash);
                        if ($existingInsideTx !== null) {
                            return $existingInsideTx;
                        }

                        $fromWallet = $walletA->id() === $input->fromWalletId ? $walletA : $walletB;
                        $toWallet = $walletA->id() === $input->toWalletId ? $walletA : $walletB;

                        if ($fromWallet->asset() !== $toWallet->asset()) {
                            throw new CurrencyMismatch();
                        }

                        $this->velocityLimitService->checkTransferAllowed($fromWallet->id(), $input->amount);
                        $money = new Money($input->amount, $fromWallet->asset());

                        $transfer = $this->transferRepository->create(
                            fromWalletId: $fromWallet->id(),
                            toWalletId: $toWallet->id(),
                            amount: $input->amount,
                            asset: $fromWallet->asset(),
                            idempotencyKey: $input->idempotencyKey,
                        );

                        $this->ledgerService->appendTransferEntries(
                            from: $fromWallet,
                            to: $toWallet,
                            amount: $money,
                            transferId: new TransferId($transfer->id()),
                            idempotencyKey: $input->idempotencyKey
                        );

                        $fromWallet->debitAvailable($money->amount());
                        $toWallet->credit($money->amount());

                        $this->walletRepository->save($fromWallet);
                        $this->walletRepository->save($toWallet);

                        $result = new TransferFundsResult(
                            transferId: $transfer->id(),
                            status: $transfer->status(),
                        );

                        $this->outboxRepository->append(TransferCompleted::class, [
                            'transfer_id' => $transfer->id(),
                            'from_wallet_id' => $fromWallet->id(),
                            'to_wallet_id' => $toWallet->id(),
                            'amount' => $input->amount,
                            'asset' => $fromWallet->asset(),
                        ]);

                        $this->idempotencyStore->store($input->idempotencyKey, $requestHash, $result->toArray());

                        return $result;
                    });

                    return $result;
                }
            );
        } catch (QueryException $exception) {
            if ((string) $exception->getCode() !== '23000') {
                throw $exception;
            }

            $existingAfterConflict = $this->findExistingResult($input->idempotencyKey, $requestHash);
            if ($existingAfterConflict === null) {
                throw $exception;
            }

            return $existingAfterConflict;
        }

        return $result;
    }

    private function findExistingResult(string $idempotencyKey, string $requestHash): ?TransferFundsResult
    {
        $existing = $this->idempotencyStore->find($idempotencyKey, $requestHash);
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

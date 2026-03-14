<?php

namespace App\Http\Controllers\Api;

use App\Application\DTO\TransferFundsInput;
use App\Application\Exceptions\IdempotencyConflictException;
use App\Application\UseCases\TransferFundsService;
use App\Domain\Ledger\Exceptions\LedgerInvariantViolation;
use App\Domain\Risk\Exceptions\VelocityLimitExceeded;
use App\Domain\Wallet\Exceptions\CurrencyMismatch;
use App\Domain\Wallet\Exceptions\InsufficientFunds;
use App\Domain\Wallet\Exceptions\InvalidWalletOperation;
use App\Http\Controllers\Controller;
use App\Http\Requests\TransferFundsRequest;
use Illuminate\Http\JsonResponse;

class TransferController extends Controller
{
    public function __construct(private readonly TransferFundsService $service)
    {
    }

    public function store(TransferFundsRequest $request): JsonResponse
    {
        $idempotencyKey = (string) $request->header('Idempotency-Key', '');
        if ($idempotencyKey === '') {
            return response()->json([
                'message' => 'Idempotency-Key header is required.',
            ], 422);
        }

        $data = $request->validated();

        try {
            $result = $this->service->handle(new TransferFundsInput(
                fromWalletId: (int) $data['from_wallet_id'],
                toWalletId: (int) $data['to_wallet_id'],
                amount: (int) $data['amount'],
                idempotencyKey: $idempotencyKey,
            ));
        } catch (InsufficientFunds|CurrencyMismatch|InvalidWalletOperation|LedgerInvariantViolation $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        } catch (IdempotencyConflictException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 409);
        } catch (VelocityLimitExceeded $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 429);
        }

        return response()->json($result->toArray());
    }
}

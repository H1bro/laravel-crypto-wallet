<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientFundsException;
use App\Services\WithdrawalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WithdrawalController extends Controller
{
    public function __construct(private readonly WithdrawalService $withdrawalService)
    {
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'wallet_id' => ['required', 'integer', 'min:1'],
            'user_id' => ['required', 'integer', 'min:1'],
            'amount' => ['required', 'integer', 'min:1'],
            'fee' => ['nullable', 'integer', 'min:0'],
            'destination_address' => ['required', 'string', 'max:128'],
            'idempotency_key' => ['required', 'string', 'max:255'],
        ]);

        try {
            $withdrawal = $this->withdrawalService->create(
                walletId: (int) $data['wallet_id'],
                userId: (int) $data['user_id'],
                amount: (int) $data['amount'],
                fee: (int) ($data['fee'] ?? 0),
                destinationAddress: (string) $data['destination_address'],
                idempotencyKey: (string) $data['idempotency_key']
            );
        } catch (InsufficientFundsException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'withdrawal_id' => $withdrawal->id,
            'status' => $withdrawal->status,
            'total_amount' => $withdrawal->total_amount,
        ]);
    }

    public function complete(Request $request, int $withdrawal): JsonResponse
    {
        $data = $request->validate([
            'tx_hash' => ['required', 'string', 'max:128'],
        ]);

        try {
            $result = $this->withdrawalService->markCompleted($withdrawal, (string) $data['tx_hash']);
        } catch (InsufficientFundsException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'withdrawal_id' => $result->id,
            'status' => $result->status,
            'tx_hash' => $result->tx_hash,
        ]);
    }

    public function fail(Request $request, int $withdrawal): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $result = $this->withdrawalService->markFailed($withdrawal, (string) $data['reason']);
        } catch (InsufficientFundsException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'withdrawal_id' => $result->id,
            'status' => $result->status,
            'reason' => $result->fail_reason,
        ]);
    }
}

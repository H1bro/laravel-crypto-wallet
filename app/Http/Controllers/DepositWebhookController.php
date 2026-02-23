<?php

namespace App\Http\Controllers;

use App\Jobs\ConfirmDepositJob;
use App\Services\DepositService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DepositWebhookController extends Controller
{
    public function __construct(private readonly DepositService $depositService)
    {
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'min:1'],
            'asset' => ['required', 'string', 'max:16'],
            'tx_hash' => ['required', 'string', 'max:128'],
            'address' => ['required', 'string', 'max:128'],
            'amount' => ['required', 'integer', 'min:1'],
            'confirmations' => ['required', 'integer', 'min:0'],
            'min_confirmations' => ['nullable', 'integer', 'min:1'],
            'payload' => ['nullable', 'array'],
        ]);

        $deposit = $this->depositService->ingest($data);
        if ($deposit->status === 'pending') {
            ConfirmDepositJob::dispatch($deposit->id);
        }

        return response()->json([
            'deposit_id' => $deposit->id,
            'status' => $deposit->status,
            'confirmations' => $deposit->confirmations,
        ]);
    }
}

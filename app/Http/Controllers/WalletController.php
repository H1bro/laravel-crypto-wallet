<?php

namespace App\Http\Controllers;

use App\Models\Wallet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $userId = (int) $request->integer('user_id', 0);
        $asset = (string) $request->input('asset', 'USDT');

        $wallet = Wallet::query()->firstOrCreate(
            ['user_id' => $userId, 'asset' => $asset],
            ['balance' => 0, 'reserved' => 0]
        );

        return response()->json([
            'wallet_id' => $wallet->id,
            'user_id' => $wallet->user_id,
            'asset' => $wallet->asset,
            'balance' => $wallet->balance,
            'reserved' => $wallet->reserved,
            'available' => $wallet->available,
        ]);
    }

    public function ledger(Request $request): JsonResponse
    {
        $walletId = (int) $request->integer('wallet_id');

        $wallet = Wallet::query()->findOrFail($walletId);
        $entries = $wallet->ledgerEntries()->latest('id')->limit(50)->get();

        return response()->json([
            'wallet_id' => $wallet->id,
            'entries' => $entries,
        ]);
    }
}

<?php

use App\Http\Controllers\DepositWebhookController;
use App\Http\Controllers\Api\TransferController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\WithdrawalController;
use Illuminate\Support\Facades\Route;

Route::get('/wallet', [WalletController::class, 'show']);
Route::get('/wallet/ledger', [WalletController::class, 'ledger']);

Route::post('/webhooks/deposits', [DepositWebhookController::class, 'store']);

Route::post('/withdrawals', [WithdrawalController::class, 'store']);
Route::post('/withdrawals/{withdrawal}/complete', [WithdrawalController::class, 'complete']);
Route::post('/withdrawals/{withdrawal}/fail', [WithdrawalController::class, 'fail']);

Route::post('/transfers', [TransferController::class, 'store']);

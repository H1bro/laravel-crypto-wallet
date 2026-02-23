<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Wallet;
use App\Services\WithdrawalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WithdrawalRaceConditionTest extends TestCase
{
    use RefreshDatabase;

    public function test_sequential_competing_withdrawals_do_not_make_negative_available(): void
    {
        $user = User::query()->create([
            'name' => 'Race User',
            'email' => 'race@example.com',
            'password' => 'secret',
        ]);

        $wallet = Wallet::query()->create([
            'user_id' => $user->id,
            'asset' => 'USDT',
            'balance' => 1000,
            'reserved' => 0,
        ]);

        /** @var WithdrawalService $service */
        $service = $this->app->make(WithdrawalService::class);

        $service->create(
            walletId: $wallet->id,
            userId: $user->id,
            amount: 700,
            fee: 0,
            destinationAddress: 'addr1',
            idempotencyKey: 'race-1'
        );

        $this->expectException(\RuntimeException::class);

        $service->create(
            walletId: $wallet->id,
            userId: $user->id,
            amount: 700,
            fee: 0,
            destinationAddress: 'addr2',
            idempotencyKey: 'race-2'
        );
    }
}

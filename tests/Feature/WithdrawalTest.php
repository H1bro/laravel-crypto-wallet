<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WithdrawalTest extends TestCase
{
    use RefreshDatabase;

    public function test_cannot_withdraw_more_than_available_balance(): void
    {
        $user = User::query()->create([
            'name' => 'Test User',
            'email' => 'withdraw@example.com',
            'password' => 'secret',
        ]);

        $wallet = Wallet::query()->create([
            'user_id' => $user->id,
            'asset' => 'USDT',
            'balance' => 1000,
            'reserved' => 0,
        ]);

        $this->postJson('/api/withdrawals', [
            'wallet_id' => $wallet->id,
            'user_id' => $user->id,
            'amount' => 1200,
            'fee' => 50,
            'destination_address' => 'TWalletAddress',
            'idempotency_key' => 'wd-1',
        ])->assertStatus(422);

        $wallet->refresh();
        $this->assertSame(1000, $wallet->balance);
        $this->assertSame(0, $wallet->reserved);
    }
}

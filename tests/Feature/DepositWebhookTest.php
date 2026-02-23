<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DepositWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_duplicate_webhook_does_not_credit_twice(): void
    {
        $user = User::query()->create([
            'name' => 'Test User',
            'email' => 'deposit@example.com',
            'password' => 'secret',
        ]);

        $payload = [
            'user_id' => $user->id,
            'asset' => 'USDT',
            'tx_hash' => '0xabc123',
            'address' => 'TWalletAddress',
            'amount' => 1500000,
            'confirmations' => 12,
            'min_confirmations' => 6,
        ];

        $this->postJson('/api/webhooks/deposits', $payload)->assertOk();
        $this->postJson('/api/webhooks/deposits', $payload)->assertOk();

        $wallet = Wallet::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame(1500000, $wallet->balance);
        $this->assertDatabaseCount('wallet_ledger_entries', 1);
    }
}

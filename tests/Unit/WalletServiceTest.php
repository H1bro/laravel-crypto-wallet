<?php

namespace Tests\Unit;

use App\Models\User;
use App\Models\Wallet;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_available_and_reserved_are_calculated_correctly(): void
    {
        $user = User::query()->create([
            'name' => 'Unit User',
            'email' => 'unit@example.com',
            'password' => 'secret',
        ]);

        $wallet = Wallet::query()->create([
            'user_id' => $user->id,
            'asset' => 'USDT',
            'balance' => 5000,
            'reserved' => 0,
        ]);

        /** @var WalletService $service */
        $service = $this->app->make(WalletService::class);

        $service->hold($wallet->id, 1500, 'hold-unit');
        $wallet->refresh();

        $this->assertSame(5000, $wallet->balance);
        $this->assertSame(1500, $wallet->reserved);
        $this->assertSame(3500, $wallet->available);

        $service->release($wallet->id, 500, 'release-unit');
        $wallet->refresh();

        $this->assertSame(1000, $wallet->reserved);
        $this->assertSame(4000, $wallet->available);
    }
}

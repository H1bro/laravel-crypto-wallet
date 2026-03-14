<?php

namespace Tests\Unit;

use App\Domain\Wallet\Exceptions\InsufficientFunds;
use App\Domain\Wallet\Wallet;
use PHPUnit\Framework\TestCase;

class DomainWalletTest extends TestCase
{
    public function test_debit_available_reduces_balance_when_funds_are_sufficient(): void
    {
        $wallet = new Wallet(
            id: 1,
            userId: 10,
            asset: 'USDT',
            balance: 1_000,
            reserved: 200,
        );

        $wallet->debitAvailable(300);

        $this->assertSame(700, $wallet->balance());
        $this->assertSame(200, $wallet->reserved());
        $this->assertSame(500, $wallet->available());
    }

    public function test_debit_available_throws_when_available_balance_is_too_low(): void
    {
        $wallet = new Wallet(
            id: 1,
            userId: 10,
            asset: 'USDT',
            balance: 1_000,
            reserved: 900,
        );

        $this->expectException(InsufficientFunds::class);

        $wallet->debitAvailable(200);
    }
}

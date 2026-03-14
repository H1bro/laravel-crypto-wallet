<?php

namespace Tests\Unit;

use App\Application\Contracts\EventBus;
use App\Application\Contracts\IdempotencyStore;
use App\Application\Contracts\RequestHasher;
use App\Application\Contracts\TransactionManager;
use App\Domain\Ledger\LedgerRepository;
use App\Domain\Locking\WalletLockService;
use App\Domain\Outbox\OutboxRepository;
use App\Domain\Transfer\TransferRepository;
use App\Domain\Wallet\WalletRepository;
use App\Infrastructure\Events\LaravelEventBus;
use App\Infrastructure\Idempotency\DatabaseIdempotencyStore;
use App\Infrastructure\Idempotency\RequestHasher as InfrastructureRequestHasher;
use App\Infrastructure\Locking\RedisWalletLockService;
use App\Infrastructure\Persistence\Eloquent\Mappers\WalletMapper;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentLedgerRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentOutboxRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentTransferRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentWalletRepository;
use App\Infrastructure\Persistence\LaravelTransactionManager;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LedgerBalanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->singleton(TransactionManager::class, LaravelTransactionManager::class);
        $this->app->singleton(EventBus::class, LaravelEventBus::class);
        $this->app->singleton(IdempotencyStore::class, DatabaseIdempotencyStore::class);
        $this->app->singleton(RequestHasher::class, InfrastructureRequestHasher::class);
        $this->app->singleton(WalletLockService::class, RedisWalletLockService::class);

        $this->app->singleton(WalletMapper::class, WalletMapper::class);
        $this->app->singleton(WalletRepository::class, EloquentWalletRepository::class);
        $this->app->singleton(LedgerRepository::class, EloquentLedgerRepository::class);
        $this->app->singleton(OutboxRepository::class, EloquentOutboxRepository::class);
        $this->app->singleton(TransferRepository::class, EloquentTransferRepository::class);
    }

    public function test_transfer_entries_are_double_entry_balanced(): void
    {
        $sender = User::query()->create([
            'name' => 'Ledger Sender',
            'email' => 'ledger-sender@example.com',
            'password' => 'secret',
        ]);

        $receiver = User::query()->create([
            'name' => 'Ledger Receiver',
            'email' => 'ledger-receiver@example.com',
            'password' => 'secret',
        ]);

        $fromWallet = Wallet::query()->create([
            'user_id' => $sender->id,
            'asset' => 'USDT',
            'balance' => 10_000,
            'reserved' => 0,
        ]);

        $toWallet = Wallet::query()->create([
            'user_id' => $receiver->id,
            'asset' => 'USDT',
            'balance' => 1_000,
            'reserved' => 0,
        ]);

        $this->postJson(
            '/api/transfers',
            [
                'from_wallet_id' => $fromWallet->id,
                'to_wallet_id' => $toWallet->id,
                'amount' => 750,
            ],
            ['Idempotency-Key' => 'ledger-balance-1']
        )->assertOk();

        $debitSum = (int) DB::table('wallet_ledger_entries')
            ->where('type', 'transfer')
            ->where('direction', 'debit')
            ->sum('amount');

        $creditSum = (int) DB::table('wallet_ledger_entries')
            ->where('type', 'transfer')
            ->where('direction', 'credit')
            ->sum('amount');

        $this->assertSame($debitSum, $creditSum);
        $this->assertSame(750, $debitSum);
    }
}

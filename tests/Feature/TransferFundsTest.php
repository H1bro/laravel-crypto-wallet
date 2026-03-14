<?php

namespace Tests\Feature;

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
use Tests\TestCase;

class TransferFundsTest extends TestCase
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

    public function test_transfer_moves_balance_and_creates_ledger_records(): void
    {
        $sender = User::query()->create([
            'name' => 'Sender',
            'email' => 'sender@example.com',
            'password' => 'secret',
        ]);

        $receiver = User::query()->create([
            'name' => 'Receiver',
            'email' => 'receiver@example.com',
            'password' => 'secret',
        ]);

        $fromWallet = Wallet::query()->create([
            'user_id' => $sender->id,
            'asset' => 'USDT',
            'balance' => 5000,
            'reserved' => 0,
        ]);

        $toWallet = Wallet::query()->create([
            'user_id' => $receiver->id,
            'asset' => 'USDT',
            'balance' => 1000,
            'reserved' => 0,
        ]);

        $this->postJson(
            '/api/transfers',
            [
                'from_wallet_id' => $fromWallet->id,
                'to_wallet_id' => $toWallet->id,
                'amount' => 700,
            ],
            ['Idempotency-Key' => 'transfer-1']
        )->assertOk()->assertJson(['status' => 'completed']);

        $fromWallet->refresh();
        $toWallet->refresh();

        $this->assertSame(4300, $fromWallet->balance);
        $this->assertSame(1700, $toWallet->balance);

        $this->assertDatabaseCount('transfers', 1);
        $this->assertDatabaseCount('wallet_ledger_entries', 2);
        $this->assertDatabaseHas('wallet_ledger_entries', [
            'wallet_id' => $fromWallet->id,
            'direction' => 'debit',
            'type' => 'transfer',
            'amount' => 700,
        ]);
        $this->assertDatabaseHas('wallet_ledger_entries', [
            'wallet_id' => $toWallet->id,
            'direction' => 'credit',
            'type' => 'transfer',
            'amount' => 700,
        ]);
    }

    public function test_transfer_is_idempotent_for_same_key(): void
    {
        $sender = User::query()->create([
            'name' => 'Sender 2',
            'email' => 'sender2@example.com',
            'password' => 'secret',
        ]);

        $receiver = User::query()->create([
            'name' => 'Receiver 2',
            'email' => 'receiver2@example.com',
            'password' => 'secret',
        ]);

        $fromWallet = Wallet::query()->create([
            'user_id' => $sender->id,
            'asset' => 'USDT',
            'balance' => 5000,
            'reserved' => 0,
        ]);

        $toWallet = Wallet::query()->create([
            'user_id' => $receiver->id,
            'asset' => 'USDT',
            'balance' => 1000,
            'reserved' => 0,
        ]);

        $payload = [
            'from_wallet_id' => $fromWallet->id,
            'to_wallet_id' => $toWallet->id,
            'amount' => 700,
        ];

        $headers = ['Idempotency-Key' => 'transfer-idem-1'];

        $this->postJson('/api/transfers', $payload, $headers)->assertOk();
        $this->postJson('/api/transfers', $payload, $headers)->assertOk();

        $fromWallet->refresh();
        $toWallet->refresh();

        $this->assertSame(4300, $fromWallet->balance);
        $this->assertSame(1700, $toWallet->balance);
        $this->assertDatabaseCount('transfers', 1);
        $this->assertDatabaseCount('wallet_ledger_entries', 2);
    }
}

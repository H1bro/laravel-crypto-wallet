<?php

namespace Tests\Feature;

use App\Application\Contracts\EventBus;
use App\Application\Contracts\IdempotencyStore;
use App\Application\Contracts\RequestHasher;
use App\Application\Contracts\TransactionManager;
use App\Domain\Ledger\LedgerRepository;
use App\Domain\Locking\WalletLockService;
use App\Domain\Outbox\OutboxRepository;
use App\Domain\Transfer\Events\TransferCompleted;
use App\Domain\Transfer\TransferRepository;
use App\Domain\Wallet\WalletRepository;
use App\Infrastructure\Idempotency\DatabaseIdempotencyStore;
use App\Infrastructure\Idempotency\RequestHasher as InfrastructureRequestHasher;
use App\Infrastructure\Jobs\PublishOutboxEventsJob;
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

class OutboxPublishingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->singleton(TransactionManager::class, LaravelTransactionManager::class);
        $this->app->singleton(IdempotencyStore::class, DatabaseIdempotencyStore::class);
        $this->app->singleton(RequestHasher::class, InfrastructureRequestHasher::class);
        $this->app->singleton(WalletLockService::class, RedisWalletLockService::class);

        $this->app->singleton(WalletMapper::class, WalletMapper::class);
        $this->app->singleton(WalletRepository::class, EloquentWalletRepository::class);
        $this->app->singleton(LedgerRepository::class, EloquentLedgerRepository::class);
        $this->app->singleton(OutboxRepository::class, EloquentOutboxRepository::class);
        $this->app->singleton(TransferRepository::class, EloquentTransferRepository::class);
    }

    public function test_publish_outbox_events_job_marks_events_processed_and_dispatches_event_bus(): void
    {
        $sender = User::query()->create([
            'name' => 'Outbox Sender',
            'email' => 'outbox-sender@example.com',
            'password' => 'secret',
        ]);

        $receiver = User::query()->create([
            'name' => 'Outbox Receiver',
            'email' => 'outbox-receiver@example.com',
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
            ['Idempotency-Key' => 'outbox-test-1']
        )->assertOk();

        $this->assertDatabaseHas('outbox_events', [
            'event_type' => TransferCompleted::class,
            'status' => 'pending',
        ]);

        $fakeEventBus = new FakeEventBus();
        $outboxRepository = $this->app->make(OutboxRepository::class);

        $job = new PublishOutboxEventsJob();
        $job->handle($outboxRepository, $fakeEventBus);

        $this->assertDatabaseHas('outbox_events', [
            'event_type' => TransferCompleted::class,
            'status' => 'processed',
        ]);

        $this->assertCount(1, $fakeEventBus->events);
        $this->assertInstanceOf(TransferCompleted::class, $fakeEventBus->events[0]);

        $processedCount = (int) DB::table('outbox_events')->where('status', 'processed')->count();
        $this->assertSame(1, $processedCount);
    }
}

final class FakeEventBus implements EventBus
{
    /** @var array<int, object> */
    public array $events = [];

    public function publish(object ...$events): void
    {
        foreach ($events as $event) {
            $this->events[] = $event;
        }
    }
}

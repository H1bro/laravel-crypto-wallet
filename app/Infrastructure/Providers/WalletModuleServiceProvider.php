<?php

namespace App\Infrastructure\Providers;

use App\Application\Contracts\EventBus;
use App\Application\Contracts\IdempotencyStore;
use App\Application\Contracts\TransactionManager;
use App\Application\Services\ReconciliationService;
use App\Console\Commands\WalletReconcileCommand;
use App\Domain\Ledger\LedgerRepository;
use App\Domain\Ledger\LedgerService;
use App\Domain\Transfer\Events\TransferCompleted;
use App\Domain\Transfer\TransferRepository;
use App\Domain\Wallet\WalletRepository;
use App\Infrastructure\Events\LaravelEventBus;
use App\Infrastructure\Events\Listeners\DispatchTransferNotificationListener;
use App\Infrastructure\Idempotency\DatabaseIdempotencyStore;
use App\Infrastructure\Persistence\Eloquent\Mappers\WalletMapper;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentLedgerRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentTransferRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentWalletRepository;
use App\Infrastructure\Persistence\LaravelTransactionManager;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class WalletModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TransactionManager::class, LaravelTransactionManager::class);
        $this->app->singleton(EventBus::class, LaravelEventBus::class);
        $this->app->singleton(IdempotencyStore::class, DatabaseIdempotencyStore::class);

        $this->app->singleton(WalletMapper::class, WalletMapper::class);
        $this->app->singleton(WalletRepository::class, EloquentWalletRepository::class);
        $this->app->singleton(LedgerRepository::class, EloquentLedgerRepository::class);
        $this->app->singleton(TransferRepository::class, EloquentTransferRepository::class);
        $this->app->singleton(LedgerService::class, LedgerService::class);
        $this->app->singleton(ReconciliationService::class, ReconciliationService::class);
    }

    public function boot(): void
    {
        Event::listen(TransferCompleted::class, DispatchTransferNotificationListener::class);
        $this->commands([
            WalletReconcileCommand::class,
        ]);
    }
}

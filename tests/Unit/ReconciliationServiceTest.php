<?php

namespace Tests\Unit;

use App\Application\Exceptions\ReconciliationException;
use App\Application\Services\ReconciliationService;
use App\Domain\Ledger\LedgerEntry;
use App\Domain\Ledger\LedgerRepository;
use App\Domain\Wallet\Wallet;
use App\Domain\Wallet\WalletRepository;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class ReconciliationServiceTest extends TestCase
{
    public function test_check_wallet_passes_when_balance_matches_ledger_sum(): void
    {
        $walletRepository = new FakeWalletRepository(new Wallet(1, 10, 'USDT', 300, 0));
        $ledgerRepository = new FakeLedgerRepository([
            new LedgerEntry(1, 1, 500, 'credit', 'deposit', 11, new DateTimeImmutable()),
            new LedgerEntry(2, 1, 200, 'debit', 'withdrawal', 12, new DateTimeImmutable()),
        ]);

        $service = new ReconciliationService($walletRepository, $ledgerRepository);
        $service->checkWallet(1);

        $this->assertTrue(true);
    }

    public function test_check_wallet_throws_when_balance_mismatch_detected(): void
    {
        $walletRepository = new FakeWalletRepository(new Wallet(1, 10, 'USDT', 350, 0));
        $ledgerRepository = new FakeLedgerRepository([
            new LedgerEntry(1, 1, 500, 'credit', 'deposit', 11, new DateTimeImmutable()),
            new LedgerEntry(2, 1, 200, 'debit', 'withdrawal', 12, new DateTimeImmutable()),
        ]);

        $service = new ReconciliationService($walletRepository, $ledgerRepository);

        $this->expectException(ReconciliationException::class);
        $service->checkWallet(1);
    }
}

final class FakeWalletRepository implements WalletRepository
{
    public function __construct(private readonly Wallet $wallet)
    {
    }

    public function getById(int $walletId): Wallet
    {
        return $this->wallet;
    }

    public function getByIdForUpdate(int $walletId): Wallet
    {
        return $this->wallet;
    }

    public function save(Wallet $wallet): void
    {
    }
}

final class FakeLedgerRepository implements LedgerRepository
{
    /** @param array<int, LedgerEntry> $entries */
    public function __construct(private readonly array $entries)
    {
    }

    public function append(LedgerEntry $entry): LedgerEntry
    {
        return $entry;
    }

    public function sumSignedByWallet(int $walletId): int
    {
        $sum = 0;

        foreach ($this->entries as $entry) {
            if ($entry->walletId() !== $walletId) {
                continue;
            }

            $sum += $entry->direction() === 'credit' ? $entry->amount() : -$entry->amount();
        }

        return $sum;
    }

    public function sumByTypeAndDirection(string $type, string $direction): int
    {
        $sum = 0;

        foreach ($this->entries as $entry) {
            if ($entry->type() === $type && $entry->direction() === $direction) {
                $sum += $entry->amount();
            }
        }

        return $sum;
    }

    public function lastLedgerIdForWallet(int $walletId): ?int
    {
        $last = null;

        foreach ($this->entries as $entry) {
            if ($entry->walletId() === $walletId) {
                $last = $entry->id();
            }
        }

        return $last;
    }
}

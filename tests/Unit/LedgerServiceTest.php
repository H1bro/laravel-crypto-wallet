<?php

namespace Tests\Unit;

use App\Domain\Ledger\Exceptions\LedgerInvariantViolation;
use App\Domain\Ledger\LedgerEntry;
use App\Domain\Ledger\LedgerRepository;
use App\Domain\Ledger\LedgerService;
use App\Domain\Transfer\TransferId;
use App\Domain\Wallet\Money;
use App\Domain\Wallet\Wallet;
use PHPUnit\Framework\TestCase;

class LedgerServiceTest extends TestCase
{
    public function test_append_transfer_entries_writes_debit_and_credit_entries(): void
    {
        $repository = new InMemoryLedgerRepository();
        $service = new LedgerService($repository);

        $from = new Wallet(1, 10, 'USDT', 5_000, 0);
        $to = new Wallet(2, 11, 'USDT', 1_000, 0);

        $service->appendTransferEntries($from, $to, new Money(700, 'USDT'), new TransferId(1001));

        $this->assertCount(2, $repository->entries);
        $this->assertSame('debit', $repository->entries[0]->direction());
        $this->assertSame('credit', $repository->entries[1]->direction());
        $this->assertSame('transfer', $repository->entries[0]->type());
        $this->assertSame(700, $repository->entries[0]->amount());
        $this->assertSame(700, $repository->entries[1]->amount());
    }

    public function test_throws_ledger_invariant_violation_when_repository_returns_unbalanced_entries(): void
    {
        $repository = new InMemoryLedgerRepository(modifyCreditAmount: 1);
        $service = new LedgerService($repository);

        $from = new Wallet(1, 10, 'USDT', 5_000, 0);
        $to = new Wallet(2, 11, 'USDT', 1_000, 0);

        $this->expectException(LedgerInvariantViolation::class);

        $service->appendTransferEntries($from, $to, new Money(700, 'USDT'), new TransferId(1002));
    }
}

final class InMemoryLedgerRepository implements LedgerRepository
{
    /** @var array<int, LedgerEntry> */
    public array $entries = [];

    public function __construct(private readonly int $modifyCreditAmount = 0)
    {
    }

    public function append(LedgerEntry $entry): LedgerEntry
    {
        $persisted = new LedgerEntry(
            id: count($this->entries) + 1,
            walletId: $entry->walletId(),
            amount: $entry->amount(),
            direction: $entry->direction(),
            type: $entry->type(),
            referenceId: $entry->referenceId(),
            createdAt: $entry->createdAt(),
            idempotencyKey: $entry->idempotencyKey(),
        );

        if ($this->modifyCreditAmount > 0 && $entry->direction() === 'credit') {
            $persisted = new LedgerEntry(
                id: $persisted->id(),
                walletId: $persisted->walletId(),
                amount: $persisted->amount() + $this->modifyCreditAmount,
                direction: $persisted->direction(),
                type: $persisted->type(),
                referenceId: $persisted->referenceId(),
                createdAt: $persisted->createdAt(),
                idempotencyKey: $persisted->idempotencyKey(),
            );
        }

        $this->entries[] = $persisted;

        return $persisted;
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

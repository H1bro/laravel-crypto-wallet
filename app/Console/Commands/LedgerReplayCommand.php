<?php

namespace App\Console\Commands;

use App\Models\Wallet;
use App\Models\WalletLedgerEntry;
use Illuminate\Console\Command;

class LedgerReplayCommand extends Command
{
    protected $signature = 'ledger:replay {--wallet_id=}';

    protected $description = 'Replay ledger entries and rebuild derived wallet state for audit/reconciliation/analytics';

    public function handle(): int
    {
        $walletId = $this->option('wallet_id');

        $query = WalletLedgerEntry::query()->orderBy('id');
        if ($walletId !== null) {
            $query->where('wallet_id', (int) $walletId);
        }

        $derivedBalances = [];

        $query->chunkById(500, function ($entries) use (&$derivedBalances): void {
            foreach ($entries as $entry) {
                $walletId = (int) $entry->wallet_id;
                $amount = (int) $entry->amount;
                $direction = (string) $entry->direction;

                if (!isset($derivedBalances[$walletId])) {
                    $derivedBalances[$walletId] = 0;
                }

                if ($direction === 'credit') {
                    $derivedBalances[$walletId] += $amount;
                } elseif ($direction === 'debit') {
                    $derivedBalances[$walletId] -= $amount;
                }
            }
        });

        $mismatches = 0;
        foreach ($derivedBalances as $id => $derivedBalance) {
            $wallet = Wallet::query()->find($id);
            if ($wallet === null) {
                continue;
            }

            $actual = (int) $wallet->balance;
            if ($actual !== $derivedBalance) {
                $mismatches++;
                $this->error(sprintf(
                    'Wallet #%d mismatch: derived=%d actual=%d',
                    $id,
                    $derivedBalance,
                    $actual
                ));
            } else {
                $this->line(sprintf('Wallet #%d replay OK (%d)', $id, $actual));
            }
        }

        $this->newLine();
        $this->info(sprintf('Replayed wallets: %d', count($derivedBalances)));
        $this->warn(sprintf('Mismatches: %d', $mismatches));

        return $mismatches > 0 ? self::FAILURE : self::SUCCESS;
    }
}

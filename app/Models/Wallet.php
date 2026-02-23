<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wallet extends Model
{
    protected $fillable = [
        'user_id',
        'asset',
        'balance',
        'reserved',
    ];

    protected $casts = [
        'balance' => 'integer',
        'reserved' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(WalletLedgerEntry::class);
    }

    public function deposits(): HasMany
    {
        return $this->hasMany(BlockchainDeposit::class);
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(WithdrawalRequest::class);
    }

    public function getAvailableAttribute(): int
    {
        return $this->balance - $this->reserved;
    }
}

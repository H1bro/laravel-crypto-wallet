<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WalletLedgerEntry extends Model
{
    protected $fillable = [
        'wallet_id',
        'direction',
        'type',
        'status',
        'amount',
        'reference_type',
        'reference_id',
        'idempotency_key',
        'meta',
        'occurred_at',
    ];

    protected $casts = [
        'amount' => 'integer',
        'meta' => 'array',
        'occurred_at' => 'datetime',
    ];

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }
}

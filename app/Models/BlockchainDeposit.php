<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlockchainDeposit extends Model
{
    protected $fillable = [
        'wallet_id',
        'user_id',
        'tx_hash',
        'address',
        'amount',
        'confirmations',
        'min_confirmations',
        'status',
        'credited_at',
        'payload',
    ];

    protected $casts = [
        'amount' => 'integer',
        'confirmations' => 'integer',
        'min_confirmations' => 'integer',
        'payload' => 'array',
        'credited_at' => 'datetime',
    ];

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function isConfirmable(): bool
    {
        return $this->status === 'pending' && $this->confirmations >= $this->min_confirmations;
    }
}

<?php

namespace App\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;

class TransferModel extends Model
{
    protected $table = 'transfers';

    protected $fillable = [
        'from_wallet_id',
        'to_wallet_id',
        'amount',
        'asset',
        'status',
        'idempotency_key',
    ];

    protected $casts = [
        'from_wallet_id' => 'integer',
        'to_wallet_id' => 'integer',
        'amount' => 'integer',
    ];
}

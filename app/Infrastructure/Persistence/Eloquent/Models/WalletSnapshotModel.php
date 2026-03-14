<?php

namespace App\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;

class WalletSnapshotModel extends Model
{
    public $timestamps = false;

    protected $table = 'wallet_snapshots';

    protected $fillable = [
        'wallet_id',
        'balance',
        'last_ledger_id',
        'created_at',
    ];

    protected $casts = [
        'wallet_id' => 'integer',
        'balance' => 'integer',
        'last_ledger_id' => 'integer',
        'created_at' => 'datetime',
    ];
}

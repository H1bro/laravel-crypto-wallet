<?php

namespace App\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;

class IdempotencyKeyModel extends Model
{
    protected $table = 'idempotency_keys';

    protected $fillable = [
        'key',
        'scope',
        'request_hash',
        'result',
    ];

    protected $casts = [
        'result' => 'array',
    ];
}

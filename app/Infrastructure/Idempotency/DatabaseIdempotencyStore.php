<?php

namespace App\Infrastructure\Idempotency;

use App\Application\Contracts\IdempotencyStore;
use App\Infrastructure\Persistence\Eloquent\Models\IdempotencyKeyModel;

class DatabaseIdempotencyStore implements IdempotencyStore
{
    private const SCOPE = 'transfer_funds';

    public function find(string $key): ?array
    {
        $record = IdempotencyKeyModel::query()
            ->where('scope', self::SCOPE)
            ->where('key', $key)
            ->first();

        if ($record === null) {
            return null;
        }

        $result = $record->result;

        return is_array($result) ? $result : null;
    }

    public function store(string $key, array $result): void
    {
        IdempotencyKeyModel::query()->updateOrCreate(
            [
                'scope' => self::SCOPE,
                'key' => $key,
            ],
            [
                'result' => $result,
            ]
        );
    }
}

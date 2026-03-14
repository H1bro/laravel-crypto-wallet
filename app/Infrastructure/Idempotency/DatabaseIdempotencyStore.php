<?php

namespace App\Infrastructure\Idempotency;

use App\Application\Contracts\IdempotencyStore;
use App\Application\Exceptions\IdempotencyConflictException;
use App\Infrastructure\Persistence\Eloquent\Models\IdempotencyKeyModel;

class DatabaseIdempotencyStore implements IdempotencyStore
{
    private const SCOPE = 'transfer_funds';

    public function find(string $key, string $requestHash): ?array
    {
        $record = IdempotencyKeyModel::query()
            ->where('scope', self::SCOPE)
            ->where('key', $key)
            ->first();

        if ($record === null) {
            return null;
        }

        $storedHash = (string) ($record->request_hash ?? '');
        if ($storedHash !== '' && $storedHash !== $requestHash) {
            throw new IdempotencyConflictException('Idempotency key was reused with a different request payload.');
        }

        $result = $record->result;

        return is_array($result) ? $result : null;
    }

    public function store(string $key, string $requestHash, array $result): void
    {
        $record = IdempotencyKeyModel::query()->firstOrNew([
            'scope' => self::SCOPE,
            'key' => $key,
        ]);

        if ($record->exists && $record->request_hash !== null && $record->request_hash !== $requestHash) {
            throw new IdempotencyConflictException('Idempotency key hash mismatch.');
        }

        $record->request_hash = $requestHash;
        $record->result = $result;
        $record->save();
    }
}

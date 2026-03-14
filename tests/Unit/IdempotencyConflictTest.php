<?php

namespace Tests\Unit;

use App\Application\Exceptions\IdempotencyConflictException;
use App\Infrastructure\Idempotency\DatabaseIdempotencyStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IdempotencyConflictTest extends TestCase
{
    use RefreshDatabase;

    public function test_throws_conflict_when_key_reused_with_different_hash(): void
    {
        $store = new DatabaseIdempotencyStore();

        $store->store('idem-key-1', 'hash-a', ['status' => 'ok']);

        $this->expectException(IdempotencyConflictException::class);

        $store->find('idem-key-1', 'hash-b');
    }
}

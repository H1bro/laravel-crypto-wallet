<?php

namespace App\Application\Contracts;

interface IdempotencyStore
{
    public function find(string $key, string $requestHash): ?array;

    public function store(string $key, string $requestHash, array $result): void;
}

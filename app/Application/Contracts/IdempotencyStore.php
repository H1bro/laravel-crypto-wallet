<?php

namespace App\Application\Contracts;

interface IdempotencyStore
{
    public function find(string $key): ?array;

    public function store(string $key, array $result): void;
}

<?php

namespace App\Application\Contracts;

interface RequestHasher
{
    public function hash(array $payload): string;
}

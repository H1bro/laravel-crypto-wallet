<?php

namespace App\Domain\Transfer;

use InvalidArgumentException;

final class TransferId
{
    public function __construct(private readonly int $value)
    {
        if ($value <= 0) {
            throw new InvalidArgumentException('TransferId must be positive.');
        }
    }

    public function toInt(): int
    {
        return $this->value;
    }
}

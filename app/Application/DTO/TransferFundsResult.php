<?php

namespace App\Application\DTO;

final class TransferFundsResult
{
    public function __construct(
        public readonly int $transferId,
        public readonly string $status,
    ) {
    }

    public function toArray(): array
    {
        return [
            'transfer_id' => $this->transferId,
            'status' => $this->status,
        ];
    }
}

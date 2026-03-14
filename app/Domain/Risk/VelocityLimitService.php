<?php

namespace App\Domain\Risk;

use App\Domain\Risk\Exceptions\VelocityLimitExceeded;
use App\Domain\Transfer\TransferRepository;
use DateTimeImmutable;

final class VelocityLimitService
{
    private const MAX_TRANSFERS_PER_MINUTE = 10;
    private const MAX_AMOUNT_PER_HOUR = 100000;

    public function __construct(private readonly TransferRepository $transferRepository)
    {
    }

    public function checkTransferAllowed(int $walletId, int $amount): void
    {
        $now = new DateTimeImmutable();

        $minuteAgo = $now->modify('-1 minute');
        $transfersPerMinute = $this->transferRepository->countOutgoingSince($walletId, $minuteAgo);
        if ($transfersPerMinute >= self::MAX_TRANSFERS_PER_MINUTE) {
            throw new VelocityLimitExceeded('Transfer count limit exceeded for the last minute.');
        }

        $hourAgo = $now->modify('-1 hour');
        $sumPerHour = $this->transferRepository->sumOutgoingAmountSince($walletId, $hourAgo);
        if (($sumPerHour + $amount) > self::MAX_AMOUNT_PER_HOUR) {
            throw new VelocityLimitExceeded('Transfer volume limit exceeded for the last hour.');
        }
    }
}

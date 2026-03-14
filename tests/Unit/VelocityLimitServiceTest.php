<?php

namespace Tests\Unit;

use App\Domain\Risk\Exceptions\VelocityLimitExceeded;
use App\Domain\Risk\VelocityLimitService;
use App\Domain\Transfer\Transfer;
use App\Domain\Transfer\TransferRepository;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class VelocityLimitServiceTest extends TestCase
{
    public function test_allows_transfer_when_limits_are_not_exceeded(): void
    {
        $repository = new FakeVelocityTransferRepository(countPerMinute: 2, sumPerHour: 1000);
        $service = new VelocityLimitService($repository);

        $service->checkTransferAllowed(walletId: 10, amount: 500);

        $this->assertTrue(true);
    }

    public function test_throws_when_transfer_count_per_minute_exceeded(): void
    {
        $repository = new FakeVelocityTransferRepository(countPerMinute: 10, sumPerHour: 1000);
        $service = new VelocityLimitService($repository);

        $this->expectException(VelocityLimitExceeded::class);

        $service->checkTransferAllowed(walletId: 10, amount: 100);
    }

    public function test_throws_when_transfer_volume_per_hour_exceeded(): void
    {
        $repository = new FakeVelocityTransferRepository(countPerMinute: 1, sumPerHour: 99_950);
        $service = new VelocityLimitService($repository);

        $this->expectException(VelocityLimitExceeded::class);

        $service->checkTransferAllowed(walletId: 10, amount: 100);
    }
}

final class FakeVelocityTransferRepository implements TransferRepository
{
    public function __construct(
        private readonly int $countPerMinute,
        private readonly int $sumPerHour,
    ) {
    }

    public function create(int $fromWalletId, int $toWalletId, int $amount, string $asset, string $idempotencyKey): Transfer
    {
        return new Transfer(1, $fromWalletId, $toWalletId, $amount, $asset, 'completed', $idempotencyKey);
    }

    public function findByIdempotencyKey(string $idempotencyKey): ?Transfer
    {
        return null;
    }

    public function countOutgoingSince(int $walletId, DateTimeImmutable $since): int
    {
        return $this->countPerMinute;
    }

    public function sumOutgoingAmountSince(int $walletId, DateTimeImmutable $since): int
    {
        return $this->sumPerHour;
    }
}

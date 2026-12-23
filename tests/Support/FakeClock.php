<?php

declare(strict_types=1);

namespace Foxbox\Pairing\Tests\Support;

use Psr\Clock\ClockInterface;

/**
 * A clock that only moves when a test tells it to.
 */
final class FakeClock implements ClockInterface
{
    private \DateTimeImmutable $now;

    public function __construct(string $now = '2026-01-15 10:00:00 UTC')
    {
        $this->now = new \DateTimeImmutable($now);
    }

    public function now(): \DateTimeImmutable
    {
        return $this->now;
    }

    public function advance(int $seconds): void
    {
        $this->now = $this->now->modify(sprintf('+%d seconds', $seconds));
    }
}

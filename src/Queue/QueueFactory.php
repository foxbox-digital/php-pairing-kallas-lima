<?php

declare(strict_types=1);

namespace Foxbox\Pairing\Queue;

use PDO;
use Psr\Clock\ClockInterface;

final class QueueFactory
{
    public function __construct(
        private PDO $pdo,
        private ClockInterface $clock,
    ) {
    }

    public function get(string $name): Queue
    {
        return new Queue($this->pdo, $name, $this->clock);
    }
}

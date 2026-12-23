<?php

declare(strict_types=1);

namespace Foxbox\Pairing\Queue;

final readonly class QueueItem
{
    /** @param array<string, mixed> $data */
    public function __construct(
        public int $id,
        public array $data,
        public int $attempts,
    ) {
    }
}

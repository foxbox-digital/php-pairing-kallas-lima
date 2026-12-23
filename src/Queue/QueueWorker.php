<?php

declare(strict_types=1);

namespace Foxbox\Pairing\Queue;

/**
 * Handles the items of one queue. Register implementations under 'queue.workers' in config/services.php.
 */
interface QueueWorker
{
    /**
     * Returning normally marks the item as done. Throwing puts it back on the queue.
     *
     * @param array<string, mixed> $data
     */
    public function processItem(array $data): void;
}

<?php

declare(strict_types=1);

namespace Foxbox\Pairing\Queue;

use Psr\Log\LoggerInterface;

/**
 * Drains the registered queues. bin/worker.php calls run() in a loop.
 */
final class QueueRunner
{
    /** @param array<string, QueueWorker> $workers keyed by queue name */
    public function __construct(
        private QueueFactory $queues,
        private LoggerInterface $logger,
        private array $workers,
    ) {
    }

    /** @return int the number of items processed successfully */
    public function run(): int
    {
        $processed = 0;

        foreach ($this->workers as $name => $worker) {
            $queue = $this->queues->get($name);

            while ($item = $queue->claimItem()) {
                try {
                    $worker->processItem($item->data);
                } catch (\Throwable $e) {
                    $this->logger->error('Queue item failed', [
                        'queue' => $name,
                        'item' => $item->id,
                        'attempt' => $item->attempts,
                        'error' => $e->getMessage(),
                    ]);
                    $queue->releaseItem($item);

                    break;
                }

                $queue->deleteItem($item);
                $processed++;
            }
        }

        return $processed;
    }
}

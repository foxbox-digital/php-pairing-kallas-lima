<?php

declare(strict_types=1);

namespace Foxbox\Pairing\Tests;

use Foxbox\Pairing\Queue\QueueFactory;
use Foxbox\Pairing\Queue\QueueRunner;
use Foxbox\Pairing\Queue\QueueWorker;

final class QueueRunnerTest extends AppTestCase
{
    public function test_a_failed_item_stays_on_the_queue_and_is_retried_on_the_next_run(): void
    {
        $worker = new class implements QueueWorker {
            public int $failuresLeft = 1;

            /** @var list<array<string, mixed>> */
            public array $received = [];

            public function processItem(array $data): void
            {
                $this->received[] = $data;

                if ($this->failuresLeft-- > 0) {
                    throw new \RuntimeException('Something went wrong');
                }
            }
        };

        $queues = $this->app->get(QueueFactory::class);
        $runner = new QueueRunner($queues, $this->logger, ['test' => $worker]);
        $queues->get('test')->createItem(['lesson_id' => 1]);

        self::assertSame(0, $runner->run());
        self::assertSame(1, $queues->get('test')->numberOfItems());
        self::assertSame('error', $this->logger->records[0]['level']);
        self::assertSame('Something went wrong', $this->logger->records[0]['context']['error']);

        self::assertSame(1, $runner->run());
        self::assertSame(0, $queues->get('test')->numberOfItems());
        self::assertSame([['lesson_id' => 1], ['lesson_id' => 1]], $worker->received);
    }
}

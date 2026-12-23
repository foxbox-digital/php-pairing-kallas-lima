<?php

declare(strict_types=1);

namespace Foxbox\Pairing\Tests;

use Foxbox\Pairing\Queue\Queue;
use Foxbox\Pairing\Queue\QueueFactory;

final class QueueTest extends AppTestCase
{
    private function queue(string $name = 'test'): Queue
    {
        return $this->app->get(QueueFactory::class)->get($name);
    }

    public function test_a_claimed_item_is_hidden_until_it_is_deleted(): void
    {
        $queue = $this->queue();
        $queue->createItem(['lesson_id' => 1]);

        $item = $queue->claimItem();

        self::assertSame(['lesson_id' => 1], $item->data);
        self::assertNull($queue->claimItem());

        $queue->deleteItem($item);

        self::assertSame(0, $queue->numberOfItems());
    }

    public function test_a_released_item_can_be_claimed_again(): void
    {
        $queue = $this->queue();
        $queue->createItem(['lesson_id' => 1]);

        $queue->releaseItem($queue->claimItem());
        $item = $queue->claimItem();

        self::assertSame(2, $item->attempts);
    }

    public function test_an_item_is_handed_out_again_when_its_lease_expires(): void
    {
        $queue = $this->queue();
        $queue->createItem(['lesson_id' => 1]);

        $first = $queue->claimItem(leaseSeconds: 30);
        $this->clock->advance(31);
        $second = $queue->claimItem(leaseSeconds: 30);

        self::assertSame($first->id, $second->id);
        self::assertSame(2, $second->attempts);
    }

    public function test_queues_do_not_see_each_others_items(): void
    {
        $this->queue('test')->createItem(['lesson_id' => 1]);

        self::assertNull($this->queue('other')->claimItem());
    }
}

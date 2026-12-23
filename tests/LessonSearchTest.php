<?php

declare(strict_types=1);

namespace Foxbox\Pairing\Tests;

use Foxbox\Pairing\Queue\Queue;
use Foxbox\Pairing\Queue\QueueFactory;
use Foxbox\Pairing\Queue\QueueRunner;
use Foxbox\Pairing\Search\SearchIndexWorker;

final class LessonSearchTest extends AppTestCase
{
    private function searchIndexQueue(): Queue
    {
        return $this->app->get(QueueFactory::class)->get(SearchIndexWorker::QUEUE);
    }

    public function test_an_edited_lesson_is_reindexed_by_the_queue_worker(): void
    {
        $lesson = $this->createLesson();

        $response = $this->controller()->update($lesson->id, ['content' => 'Now about webhooks.']);

        self::assertSame(200, $response['status']);
        self::assertSame(1, $this->searchIndexQueue()->numberOfItems());
        self::assertSame([], $this->controller()->search('webhooks')['body']['results']);

        self::assertSame(1, $this->app->get(QueueRunner::class)->run());

        $results = $this->controller()->search('webhooks')['body']['results'];
        self::assertCount(1, $results);
        self::assertSame($lesson->id, $results[0]['id']);
        self::assertSame(0, $this->searchIndexQueue()->numberOfItems());
    }

    public function test_an_edit_replaces_the_previous_index_entry(): void
    {
        $lesson = $this->createLesson(content: 'A lesson about caching.');
        $runner = $this->app->get(QueueRunner::class);

        $this->controller()->update($lesson->id, ['content' => 'A lesson about caching.']);
        $runner->run();
        $this->controller()->update($lesson->id, ['content' => 'Now about webhooks.']);
        $runner->run();

        self::assertSame([], $this->controller()->search('caching')['body']['results']);
        self::assertCount(1, $this->controller()->search('webhooks')['body']['results']);
    }

    public function test_a_queued_reindex_for_a_lesson_that_no_longer_exists_is_dropped(): void
    {
        $this->searchIndexQueue()->createItem(['lesson_id' => 999]);

        self::assertSame(1, $this->app->get(QueueRunner::class)->run());
        self::assertSame(0, $this->searchIndexQueue()->numberOfItems());
        self::assertSame([], $this->logger->records);
    }

    public function test_it_rejects_an_empty_title(): void
    {
        $lesson = $this->createLesson();

        $response = $this->controller()->update($lesson->id, ['title' => ' ']);

        self::assertSame(422, $response['status']);
        self::assertSame(0, $this->searchIndexQueue()->numberOfItems());
    }
}

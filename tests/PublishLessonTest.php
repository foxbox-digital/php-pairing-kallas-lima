<?php

declare(strict_types=1);

namespace Foxbox\Pairing\Tests;

final class PublishLessonTest extends AppTestCase
{
    public function test_it_publishes_a_lesson_and_stores_the_generated_summary(): void
    {
        $lesson = $this->createLesson();
        $this->ai->result = 'Generated summary';

        $response = $this->controller()->publish($lesson->id);

        self::assertSame(200, $response['status']);
        self::assertTrue($response['body']['success']);
        self::assertSame('Generated summary', $response['body']['lesson']['summary']);

        $stored = $this->lessons()->find($lesson->id);
        self::assertNotNull($stored->publishedAt);
        self::assertSame('Generated summary', $stored->summary);
        self::assertSame(1, $this->ai->calls);
    }

    public function test_it_sends_a_notification_to_the_instructor(): void
    {
        $lesson = $this->createLesson(instructorEmail: 'teacher@example.com');

        $this->controller()->publish($lesson->id);

        self::assertCount(1, $this->mailer->sent);
        self::assertSame('teacher@example.com', $this->mailer->sent[0]['to']);
        self::assertSame($lesson->id, $this->mailer->sent[0]['lessonId']);
    }
}

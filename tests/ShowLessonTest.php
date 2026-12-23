<?php

declare(strict_types=1);

namespace Foxbox\Pairing\Tests;

final class ShowLessonTest extends AppTestCase
{
    public function test_it_returns_a_lesson(): void
    {
        $lesson = $this->createLesson(title: 'Introduction to APIs');

        $response = $this->controller()->show($lesson->id);

        self::assertSame(200, $response['status']);
        self::assertSame('Introduction to APIs', $response['body']['lesson']['title']);
        self::assertNull($response['body']['lesson']['published_at']);
        self::assertNull($response['body']['lesson']['summary']);
    }

    public function test_it_answers_404_for_a_lesson_that_does_not_exist(): void
    {
        $response = $this->controller()->show(999);

        self::assertSame(404, $response['status']);
        self::assertFalse($response['body']['success']);
    }
}

<?php

declare(strict_types=1);

namespace Foxbox\Pairing\Tests\Support;

use Foxbox\Pairing\Model\Lesson;
use Foxbox\Pairing\Service\Mailer;

final class FakeMailer implements Mailer
{
    /** @var list<array{to:string, lessonId:int, summary:?string}> */
    public array $sent = [];

    public function sendLessonPublished(string $to, Lesson $lesson): void
    {
        $this->sent[] = ['to' => $to, 'lessonId' => $lesson->id, 'summary' => $lesson->summary];
    }
}

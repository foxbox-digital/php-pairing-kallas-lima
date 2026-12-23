<?php

declare(strict_types=1);

namespace Foxbox\Pairing\Service;

use Foxbox\Pairing\Model\Lesson;

interface Mailer
{
    public function sendLessonPublished(string $to, Lesson $lesson): void;
}

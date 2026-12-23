<?php

declare(strict_types=1);

namespace Foxbox\Pairing\Service;

use Foxbox\Pairing\Model\Lesson;

/**
 * Local stand-in for the mail transport: every message is appended to a log file.
 */
final class LogMailer implements Mailer
{
    public function __construct(private string $logFile)
    {
    }

    public function sendLessonPublished(string $to, Lesson $lesson): void
    {
        $line = json_encode([
            'sent_at' => date(DATE_ATOM),
            'to' => $to,
            'subject' => sprintf('Your lesson "%s" is live', $lesson->title),
            'lesson_id' => $lesson->id,
            'summary' => $lesson->summary,
        ]);

        file_put_contents($this->logFile, $line . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}

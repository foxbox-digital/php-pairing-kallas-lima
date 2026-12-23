<?php

declare(strict_types=1);

namespace Foxbox\Pairing\Controller;

use Foxbox\Pairing\Queue\QueueFactory;
use Foxbox\Pairing\Repository\LessonRepository;
use Foxbox\Pairing\Search\LessonSearchIndex;
use Foxbox\Pairing\Search\SearchIndexWorker;
use Foxbox\Pairing\Service\AiSummaryClient;
use Foxbox\Pairing\Service\Mailer;

/**
 * Every action returns the HTTP status and the JSON body to send.
 *
 * TODO: split into one class per action (backlog #3) and return PSR-7 responses (backlog #4).
 */
final class LessonController
{
    public function __construct(
        private LessonRepository $lessons,
        private AiSummaryClient $ai,
        private Mailer $mailer,
        private QueueFactory $queues,
        private LessonSearchIndex $searchIndex,
    ) {
    }

    /** @return array{status:int, body:array<string,mixed>} */
    public function show(int $lessonId): array
    {
        $lesson = $this->lessons->find($lessonId);

        if ($lesson === null) {
            return ['status' => 404, 'body' => ['success' => false, 'error' => 'Lesson not found']];
        }

        return ['status' => 200, 'body' => ['success' => true, 'lesson' => $lesson->toArray()]];
    }

    /**
     * @param array<string, mixed> $input
     * @return array{status:int, body:array<string,mixed>}
     */
    public function update(int $lessonId, array $input): array
    {
        $lesson = $this->lessons->find($lessonId);

        if ($lesson === null) {
            return ['status' => 404, 'body' => ['success' => false, 'error' => 'Lesson not found']];
        }

        foreach (['title', 'content'] as $field) {
            if (!array_key_exists($field, $input)) {
                continue;
            }

            if (!is_string($input[$field]) || trim($input[$field]) === '') {
                return ['status' => 422, 'body' => ['success' => false, 'error' => "$field must be a non-empty string"]];
            }

            $lesson->$field = $input[$field];
        }

        $this->lessons->save($lesson);
        $this->queues->get(SearchIndexWorker::QUEUE)->createItem(['lesson_id' => $lesson->id]);

        return ['status' => 200, 'body' => ['success' => true, 'lesson' => $lesson->toArray()]];
    }

    /** @return array{status:int, body:array<string,mixed>} */
    public function publish(int $lessonId): array
    {
        $lesson = $this->lessons->find($lessonId);

        $lesson->publishedAt = new \DateTimeImmutable();

        $lesson->summary = $this->ai->summarize(
            $lesson->title,
            $lesson->content,
        );

        $this->lessons->save($lesson);

        $this->mailer->sendLessonPublished(
            $lesson->instructorEmail,
            $lesson,
        );

        return ['status' => 200, 'body' => ['success' => true, 'lesson' => $lesson->toArray()]];
    }

    /** @return array{status:int, body:array<string,mixed>} */
    public function search(string $word): array
    {
        $lessons = $this->lessons->findMany($this->searchIndex->search($word));

        return [
            'status' => 200,
            'body' => [
                'success' => true,
                'results' => array_map(static fn ($lesson) => $lesson->toArray(), $lessons),
            ],
        ];
    }
}

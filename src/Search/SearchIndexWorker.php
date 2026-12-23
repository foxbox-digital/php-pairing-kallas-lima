<?php

declare(strict_types=1);

namespace Foxbox\Pairing\Search;

use Foxbox\Pairing\Queue\QueueWorker;
use Foxbox\Pairing\Repository\LessonRepository;

/**
 * Rebuilds the search index entry of a lesson after it was edited.
 */
final class SearchIndexWorker implements QueueWorker
{
    public const QUEUE = 'search_index';

    public function __construct(
        private LessonRepository $lessons,
        private LessonSearchIndex $index,
    ) {
    }

    public function processItem(array $data): void
    {
        $lesson = $this->lessons->find((int) $data['lesson_id']);

        if ($lesson === null) {
            return;
        }

        $this->index->index($lesson);
    }
}

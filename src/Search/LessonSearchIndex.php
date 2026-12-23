<?php

declare(strict_types=1);

namespace Foxbox\Pairing\Search;

use Foxbox\Pairing\Model\Lesson;
use PDO;

final class LessonSearchIndex
{
    public function __construct(private PDO $pdo)
    {
    }

    public function index(Lesson $lesson): void
    {
        $words = preg_split(
            '/[^a-z0-9]+/',
            strtolower($lesson->title . ' ' . $lesson->content),
            -1,
            PREG_SPLIT_NO_EMPTY,
        ) ?: [];
        // TODO: replace with SQLite FTS5 (backlog #6).
        $terms = array_unique(array_filter($words, static fn (string $word): bool => strlen($word) >= 3));

        $statement = $this->pdo->prepare(
            'INSERT OR REPLACE INTO lesson_search_index (lesson_id, terms, indexed_at) VALUES (:id, :terms, :at)'
        );
        $statement->execute([
            'id' => $lesson->id,
            'terms' => ' ' . implode(' ', $terms) . ' ',
            'at' => date(DATE_ATOM),
        ]);
    }

    /** @return list<int> ids of the lessons containing the word */
    public function search(string $word): array
    {
        $word = (string) preg_replace('/[^a-z0-9]+/', '', strtolower($word));

        if ($word === '') {
            return [];
        }

        $statement = $this->pdo->prepare(
            'SELECT lesson_id FROM lesson_search_index WHERE terms LIKE :pattern ORDER BY lesson_id'
        );
        $statement->execute(['pattern' => '% ' . $word . ' %']);

        return array_map(intval(...), $statement->fetchAll(PDO::FETCH_COLUMN));
    }
}

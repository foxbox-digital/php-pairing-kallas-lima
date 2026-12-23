<?php

declare(strict_types=1);

namespace Foxbox\Pairing\Repository;

use Foxbox\Pairing\Model\Lesson;
use PDO;

final class LessonRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function find(int $id): ?Lesson
    {
        $statement = $this->pdo->prepare('SELECT * FROM lessons WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    /**
     * @param list<int> $ids
     * @return list<Lesson>
     */
    public function findMany(array $ids): array
    {
        // TODO: one query instead of one per id (backlog #10).
        return array_values(array_filter(array_map($this->find(...), $ids)));
    }

    public function create(string $title, string $content, string $instructorEmail): Lesson
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO lessons (title, content, instructor_email) VALUES (:title, :content, :email)'
        );
        $statement->execute(['title' => $title, 'content' => $content, 'email' => $instructorEmail]);

        return new Lesson((int) $this->pdo->lastInsertId(), $title, $content, $instructorEmail);
    }

    public function save(Lesson $lesson): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE lessons
                SET title = :title,
                    content = :content,
                    instructor_email = :email,
                    published_at = :published_at,
                    summary = :summary
              WHERE id = :id'
        );
        $statement->execute([
            'id' => $lesson->id,
            'title' => $lesson->title,
            'content' => $lesson->content,
            'email' => $lesson->instructorEmail,
            'published_at' => $lesson->publishedAt?->format(DATE_ATOM),
            'summary' => $lesson->summary,
        ]);
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): Lesson
    {
        return new Lesson(
            id: (int) $row['id'],
            title: $row['title'],
            content: $row['content'],
            instructorEmail: $row['instructor_email'],
            publishedAt: $row['published_at'] === null ? null : new \DateTimeImmutable($row['published_at']),
            summary: $row['summary'],
        );
    }
}

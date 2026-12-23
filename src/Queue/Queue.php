<?php

declare(strict_types=1);

namespace Foxbox\Pairing\Queue;

use PDO;
use Psr\Clock\ClockInterface;

/**
 * A named, database-backed queue.
 *
 * A claimed item is hidden from other consumers until it is deleted, released,
 * or its lease runs out.
 */
final class Queue
{
    public function __construct(
        private PDO $pdo,
        private string $name,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     * @return int the id of the new item
     */
    public function createItem(array $data): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO queue_items (queue, data, created_at) VALUES (:queue, :data, :now)'
        );
        $statement->execute([
            'queue' => $this->name,
            'data' => json_encode($data, JSON_THROW_ON_ERROR),
            'now' => $this->clock->now()->getTimestamp(),
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function claimItem(int $leaseSeconds = 30): ?QueueItem
    {
        $now = $this->clock->now()->getTimestamp();

        $this->pdo->exec('BEGIN IMMEDIATE');

        try {
            $select = $this->pdo->prepare(
                'SELECT id, data, attempts FROM queue_items
                  WHERE queue = :queue AND claimed_until <= :now
                  ORDER BY id LIMIT 1'
            );
            $select->execute(['queue' => $this->name, 'now' => $now]);
            $row = $select->fetch();

            if ($row !== false) {
                $claim = $this->pdo->prepare(
                    'UPDATE queue_items SET claimed_until = :until, attempts = attempts + 1 WHERE id = :id'
                );
                $claim->execute(['until' => $now + $leaseSeconds, 'id' => $row['id']]);
            }

            $this->pdo->exec('COMMIT');
        } catch (\Throwable $e) {
            $this->pdo->exec('ROLLBACK');

            throw $e;
        }

        if ($row === false) {
            return null;
        }

        return new QueueItem(
            (int) $row['id'],
            json_decode($row['data'], true, flags: JSON_THROW_ON_ERROR),
            (int) $row['attempts'] + 1,
        );
    }

    public function deleteItem(QueueItem $item): void
    {
        $this->pdo->prepare('DELETE FROM queue_items WHERE id = :id')->execute(['id' => $item->id]);
    }

    /** Makes a claimed item available again straight away. */
    public function releaseItem(QueueItem $item): void
    {
        $this->pdo->prepare('UPDATE queue_items SET claimed_until = 0 WHERE id = :id')->execute(['id' => $item->id]);
    }

    public function numberOfItems(): int
    {
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM queue_items WHERE queue = :queue');
        $statement->execute(['queue' => $this->name]);

        return (int) $statement->fetchColumn();
    }
}

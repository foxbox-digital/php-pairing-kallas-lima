<?php

declare(strict_types=1);

namespace Foxbox\Pairing;

use PDO;

final class Database
{
    public static function connect(string $dsn): PDO
    {
        $pdo = new PDO($dsn, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        // The web server and the queue worker share the same SQLite file.
        $pdo->exec('PRAGMA busy_timeout = 5000');
        $pdo->exec('PRAGMA journal_mode = WAL');

        return $pdo;
    }

    public static function install(PDO $pdo): void
    {
        $pdo->exec((string) file_get_contents(dirname(__DIR__) . '/database/schema.sql'));
    }
}

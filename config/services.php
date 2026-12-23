<?php

declare(strict_types=1);

use Foxbox\Pairing\Clock\SystemClock;
use Foxbox\Pairing\Database;
use Foxbox\Pairing\Log\StderrLogger;
use Foxbox\Pairing\Queue\QueueRunner;
use Foxbox\Pairing\Search\SearchIndexWorker;
use Foxbox\Pairing\Service\AiSummaryClient;
use Foxbox\Pairing\Service\HttpAiSummaryClient;
use Foxbox\Pairing\Service\LogMailer;
use Foxbox\Pairing\Service\Mailer;
use GuzzleHttp\Client;
use Psr\Clock\ClockInterface;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

use function DI\autowire;
use function DI\create;
use function DI\env;
use function DI\factory;
use function DI\get;

/*
 * PHP-DI definitions (https://php-di.org). Classes are autowired from their
 * constructor type hints, so only the entries that need help are listed here.
 */

$root = dirname(__DIR__);

return [
    // Settings
    'db.dsn' => env('DB_DSN', 'sqlite:' . $root . '/var/app.sqlite'),
    'ai.base_url' => env('AI_BASE_URL', 'http://127.0.0.1:8766'),
    'mail.log' => $root . '/var/mail.log',

    // Services that cannot be autowired
    PDO::class => factory([Database::class, 'connect'])->parameter('dsn', get('db.dsn')),
    ClockInterface::class => create(SystemClock::class),
    LoggerInterface::class => create(StderrLogger::class),
    Mailer::class => create(LogMailer::class)->constructor(get('mail.log')),

    // AI summary provider
    'ai.http_client' => factory(static fn (ContainerInterface $c) => new Client([
        'base_uri' => $c->get('ai.base_url'),
    ])),
    AiSummaryClient::class => create(HttpAiSummaryClient::class)->constructor(get('ai.http_client')),

    // Every queue the worker process drains, keyed by queue name
    'queue.workers' => [
        SearchIndexWorker::QUEUE => get(SearchIndexWorker::class),
    ],
    QueueRunner::class => autowire()->constructorParameter('workers', get('queue.workers')),
];

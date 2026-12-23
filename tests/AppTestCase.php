<?php

declare(strict_types=1);

namespace Foxbox\Pairing\Tests;

use DI\Container;
use Foxbox\Pairing\App;
use Foxbox\Pairing\Controller\LessonController;
use Foxbox\Pairing\Database;
use Foxbox\Pairing\Model\Lesson;
use Foxbox\Pairing\Repository\LessonRepository;
use Foxbox\Pairing\Service\AiSummaryClient;
use Foxbox\Pairing\Service\Mailer;
use Foxbox\Pairing\Tests\Support\FakeAiSummaryClient;
use Foxbox\Pairing\Tests\Support\FakeClock;
use Foxbox\Pairing\Tests\Support\FakeLogger;
use Foxbox\Pairing\Tests\Support\FakeMailer;
use PDO;
use PHPUnit\Framework\TestCase;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

/**
 * Boots the real application against an in-memory database, with the AI
 * provider, the mailer, the logger and the clock replaced by fakes.
 */
abstract class AppTestCase extends TestCase
{
    protected Container $app;
    protected FakeAiSummaryClient $ai;
    protected FakeMailer $mailer;
    protected FakeLogger $logger;
    protected FakeClock $clock;

    protected function setUp(): void
    {
        $this->ai = new FakeAiSummaryClient();
        $this->mailer = new FakeMailer();
        $this->logger = new FakeLogger();
        $this->clock = new FakeClock();

        $this->app = App::boot([
            'db.dsn' => 'sqlite::memory:',
            AiSummaryClient::class => $this->ai,
            Mailer::class => $this->mailer,
            LoggerInterface::class => $this->logger,
            ClockInterface::class => $this->clock,
        ]);

        Database::install($this->app->get(PDO::class));
    }

    protected function controller(): LessonController
    {
        return $this->app->get(LessonController::class);
    }

    protected function lessons(): LessonRepository
    {
        return $this->app->get(LessonRepository::class);
    }

    protected function createLesson(
        string $title = 'Introduction to APIs',
        string $content = 'A lesson about HTTP APIs and integrations.',
        string $instructorEmail = 'instructor@example.com',
    ): Lesson {
        return $this->lessons()->create($title, $content, $instructorEmail);
    }
}

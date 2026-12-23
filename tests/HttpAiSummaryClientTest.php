<?php

declare(strict_types=1);

namespace Foxbox\Pairing\Tests;

use Foxbox\Pairing\Service\HttpAiSummaryClient;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class HttpAiSummaryClientTest extends TestCase
{
    public function test_it_sends_the_lesson_to_the_provider_and_returns_the_summary(): void
    {
        $requests = [];
        $handler = HandlerStack::create(new MockHandler([
            new Response(200, ['Content-Type' => 'application/json'], '{"summary": "A short summary."}'),
        ]));
        $handler->push(Middleware::history($requests));
        $client = new HttpAiSummaryClient(new Client(['handler' => $handler, 'base_uri' => 'http://ai.test']));

        $summary = $client->summarize('Introduction to APIs', 'A lesson about HTTP APIs.');

        self::assertSame('A short summary.', $summary);

        $request = $requests[0]['request'];
        self::assertSame('POST', $request->getMethod());
        self::assertSame('/summarize', $request->getUri()->getPath());
        self::assertSame(
            ['title' => 'Introduction to APIs', 'content' => 'A lesson about HTTP APIs.'],
            json_decode((string) $request->getBody(), true),
        );
    }
}

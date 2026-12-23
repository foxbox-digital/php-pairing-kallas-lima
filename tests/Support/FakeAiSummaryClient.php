<?php

declare(strict_types=1);

namespace Foxbox\Pairing\Tests\Support;

use Foxbox\Pairing\Service\AiSummaryClient;

final class FakeAiSummaryClient implements AiSummaryClient
{
    public int $calls = 0;

    public function __construct(public string $result = 'A short generated summary.')
    {
    }

    public function summarize(string $title, string $content): string
    {
        $this->calls++;

        return $this->result;
    }
}

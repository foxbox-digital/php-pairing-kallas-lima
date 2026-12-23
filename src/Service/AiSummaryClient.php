<?php

declare(strict_types=1);

namespace Foxbox\Pairing\Service;

interface AiSummaryClient
{
    public function summarize(string $title, string $content): string;
}

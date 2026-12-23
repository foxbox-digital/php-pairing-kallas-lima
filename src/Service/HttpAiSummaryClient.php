<?php

declare(strict_types=1);

namespace Foxbox\Pairing\Service;

use GuzzleHttp\ClientInterface;

/**
 * Talks to the third-party summary provider. See docs/ai-provider.md.
 */
final class HttpAiSummaryClient implements AiSummaryClient
{
    public function __construct(private ClientInterface $http)
    {
    }

    public function summarize(string $title, string $content): string
    {
        $response = $this->http->request('POST', '/summarize', [
            'json' => ['title' => $title, 'content' => $content],
        ]);

        return json_decode((string) $response->getBody(), true)['summary'];
    }
}

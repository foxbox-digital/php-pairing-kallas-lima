<?php

declare(strict_types=1);

/*
 * Local sandbox of the third-party AI summary provider.
 *
 * This is NOT part of the application: treat it as a service owned by another
 * company. Its contract is described in docs/ai-provider.md.
 */

ignore_user_abort(true);

$var = dirname(__DIR__) . '/var';
is_dir($var) || mkdir($var, 0777, true);

function respond(int $status, array $body, array $headers = []): never
{
    http_response_code($status);
    header('Content-Type: application/json');

    foreach ($headers as $name => $value) {
        header($name . ': ' . $value);
    }

    echo json_encode($body), PHP_EOL;

    exit;
}

/** Reads the idempotency store, lets $change modify it, and writes it back. */
function idempotencyStore(string $file, ?callable $change = null): array
{
    $handle = fopen($file, 'c+');
    flock($handle, LOCK_EX);
    $entries = json_decode((string) stream_get_contents($handle), true) ?: [];

    if ($change !== null) {
        $entries = $change($entries);
        ftruncate($handle, 0);
        rewind($handle);
        fwrite($handle, json_encode($entries));
    }

    flock($handle, LOCK_UN);
    fclose($handle);

    return $entries;
}

$path = (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $path !== '/summarize') {
    respond(404, ['error' => 'Not found']);
}

$input = json_decode((string) file_get_contents('php://input'), true);

if (!is_array($input) || !is_string($input['title'] ?? null) || !is_string($input['content'] ?? null)) {
    respond(422, ['error' => 'title and content are required']);
}

$mode = is_file($var . '/ai-mode') ? trim((string) file_get_contents($var . '/ai-mode')) : 'flaky';

if ($mode === 'flaky') {
    $roll = random_int(1, 100);
    $mode = match (true) {
        $roll <= 65 => 'ok',
        $roll <= 80 => 'slow',
        $roll <= 90 => 'down',
        default => 'garbage',
    };
}

$key = $_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? null;
error_log(sprintf('[ai] "%s" -> %s%s', $input['title'], $mode, $key === null ? '' : ' (key ' . $key . ')'));

if ($mode === 'down') {
    respond(503, ['error' => 'Service temporarily unavailable']);
}

$storeFile = $var . '/ai-idempotency.json';

if ($key !== null) {
    $known = idempotencyStore($storeFile);

    if (isset($known[$key])) {
        respond(200, ['summary' => $known[$key]], ['Idempotent-Replayed' => 'true']);
    }
}

if ($mode === 'garbage') {
    respond(200, ['message' => 'Model is warming up, please try again shortly']);
}

// Generating a summary takes a while.
usleep(random_int(2_000_000, 3_000_000));

$text = trim((string) preg_replace('/\s+/', ' ', $input['content']));
$firstSentence = preg_split('/(?<=[.!?])\s+/', $text)[0] ?? $text;
$summary = 'In this lesson: ' . (strlen($firstSentence) > 160 ? rtrim(substr($firstSentence, 0, 157)) . '...' : $firstSentence);

// One line per billed generation.
file_put_contents(
    $var . '/ai-usage.log',
    json_encode(['at' => date(DATE_ATOM), 'title' => $input['title'], 'idempotency_key' => $key]) . PHP_EOL,
    FILE_APPEND | LOCK_EX,
);

if ($key !== null) {
    idempotencyStore($storeFile, static fn (array $entries): array => $entries + [$key => $summary]);
}

if ($mode === 'slow') {
    // The summary exists and was billed, but the answer is late.
    sleep(12);
}

respond(200, ['summary' => $summary]);

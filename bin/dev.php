<?php

declare(strict_types=1);

// Starts everything needed locally: the app, the AI provider sandbox and the queue worker.
// Ports can be changed with APP_PORT and AI_PORT. APP_HOST sets the address to listen on (Docker uses 0.0.0.0).

$root = dirname(__DIR__);

if (!is_file($root . '/var/app.sqlite')) {
    fwrite(STDERR, 'No database found. Run "composer app:setup" first.' . PHP_EOL);
    exit(1);
}

$host = getenv('APP_HOST') ?: '127.0.0.1';
$appPort = getenv('APP_PORT') ?: '8765';
$aiPort = getenv('AI_PORT') ?: '8766';
$env = array_merge(getenv(), ['AI_BASE_URL' => 'http://127.0.0.1:' . $aiPort]);

// The sandbox must answer several requests at once (not available on Windows).
$aiEnv = PHP_OS_FAMILY === 'Windows' ? $env : $env + ['PHP_CLI_SERVER_WORKERS' => '4'];

$commands = [
    'app' => [[PHP_BINARY, '-S', $host . ':' . $appPort, $root . '/public/index.php'], $env],
    'ai sandbox' => [[PHP_BINARY, '-S', $host . ':' . $aiPort, $root . '/fake-ai/server.php'], $aiEnv],
    'worker' => [[PHP_BINARY, $root . '/bin/worker.php'], $env],
];

$processes = [];

foreach ($commands as $name => [$command, $processEnv]) {
    $process = proc_open($command, [STDIN, STDOUT, STDERR], $pipes, $root, $processEnv);

    if ($process === false) {
        fwrite(STDERR, "Could not start the $name process." . PHP_EOL);
        exit(1);
    }

    $processes[$name] = $process;
}

$stop = static function () use (&$processes): void {
    foreach ($processes as $process) {
        $status = proc_get_status($process);

        if (!$status['running']) {
            continue;
        }

        // The built-in server does not stop the workers it forked, so collect them first.
        $children = [];

        if (PHP_OS_FAMILY !== 'Windows') {
            exec('pgrep -P ' . (int) $status['pid'] . ' 2>/dev/null', $children);
        }

        proc_terminate($process);

        if ($children !== []) {
            exec('kill ' . implode(' ', array_map(intval(...), $children)) . ' 2>/dev/null');
        }
    }

    $processes = [];
};

register_shutdown_function($stop);

if (function_exists('pcntl_async_signals')) {
    pcntl_async_signals(true);
    pcntl_signal(SIGINT, static fn () => exit(0));
    pcntl_signal(SIGTERM, static fn () => exit(0));
}

echo PHP_EOL;
echo "App:         http://127.0.0.1:$appPort" . PHP_EOL;
echo "AI sandbox:  http://127.0.0.1:$aiPort" . PHP_EOL;
echo 'Press Ctrl+C to stop.' . PHP_EOL . PHP_EOL;

while (true) {
    foreach ($processes as $name => $process) {
        if (!proc_get_status($process)['running']) {
            fwrite(STDERR, "The $name process stopped. Is the port already in use?" . PHP_EOL);
            exit(1);
        }
    }

    usleep(250_000);
}

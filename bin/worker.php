<?php

declare(strict_types=1);

use Foxbox\Pairing\App;
use Foxbox\Pairing\Queue\QueueRunner;

require dirname(__DIR__) . '/vendor/autoload.php';

// Usage: php bin/worker.php [--once]
$once = in_array('--once', $argv, true);
$runner = App::boot()->get(QueueRunner::class);

fwrite(STDERR, '[worker] started' . PHP_EOL);

do {
    $processed = $runner->run();

    if ($processed > 0) {
        fwrite(STDERR, sprintf('[worker] processed %d item(s)', $processed) . PHP_EOL);
    }

    if (!$once) {
        sleep(1);
    }
} while (!$once);

<?php

declare(strict_types=1);

namespace Foxbox\Pairing\Log;

use Psr\Log\AbstractLogger;

/**
 * Writes every record to the PHP error log, which `composer dev` prints in the terminal.
 */
final class StderrLogger extends AbstractLogger
{
    public function log($level, string|\Stringable $message, array $context = []): void
    {
        error_log(sprintf(
            '[%s] %s%s',
            $level,
            $message,
            $context === [] ? '' : ' ' . json_encode($context, JSON_UNESCAPED_SLASHES),
        ));
    }
}

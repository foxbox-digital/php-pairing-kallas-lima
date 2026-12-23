<?php

declare(strict_types=1);

namespace Foxbox\Pairing;

use DI\Container;
use DI\ContainerBuilder;

final class App
{
    /**
     * Builds the service container from config/services.php.
     *
     * @param array<string, mixed> $overrides definitions that replace the configured ones; used by the tests
     */
    public static function boot(array $overrides = []): Container
    {
        $builder = new ContainerBuilder();
        $builder->addDefinitions(dirname(__DIR__) . '/config/services.php');
        $builder->addDefinitions($overrides);

        return $builder->build();
    }
}

<?php

declare(strict_types=1);

namespace PhpReplay\Config;

use RuntimeException;

final class ConfigLoader
{
    public function load(?string $path = null): Config
    {
        $path ??= getcwd() . DIRECTORY_SEPARATOR . 'php-replay.php';
        if (!is_file($path)) {
            return new Config();
        }

        $values = (static fn (string $file): mixed => require $file)($path);
        if (!is_array($values)) {
            throw new RuntimeException(sprintf('Configuration file "%s" must return an array.', $path));
        }

        return Config::fromArray($values);
    }
}

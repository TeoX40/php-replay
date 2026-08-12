<?php

declare(strict_types=1);

namespace PhpReplay\Support;

use InvalidArgumentException;

final class JsonPath
{
    public static function remove(mixed $value, string $path): mixed
    {
        $segments = explode('.', $path);
        if ($path === '' || in_array('', $segments, true)) {
            throw new InvalidArgumentException('A JSON path must contain non-empty dot-separated segments.');
        }

        self::removeAt($value, $segments, 0);

        return $value;
    }

    /** @param iterable<string> $paths */
    public static function removeMany(mixed $value, iterable $paths): mixed
    {
        foreach ($paths as $path) {
            $value = self::remove($value, $path);
        }

        return $value;
    }

    /** @param list<string> $segments */
    private static function removeAt(mixed &$value, array $segments, int $offset): void
    {
        if (!is_array($value)) {
            return;
        }

        $segment = $segments[$offset];
        $last = $offset === count($segments) - 1;

        if ($segment === '*') {
            if ($last) {
                $value = [];
                return;
            }

            foreach ($value as &$child) {
                self::removeAt($child, $segments, $offset + 1);
            }
            unset($child);

            return;
        }

        if ($last) {
            unset($value[$segment]);
            return;
        }

        if (array_key_exists($segment, $value)) {
            self::removeAt($value[$segment], $segments, $offset + 1);
        }
    }
}

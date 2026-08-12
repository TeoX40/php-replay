<?php

declare(strict_types=1);

namespace PhpReplay\Normalize;

use InvalidArgumentException;
use JsonException;

final readonly class JsonNormalizer implements NormalizerInterface
{
    /**
     * @param list<string> $ignoredPaths
     */
    public function __construct(private array $ignoredPaths = [])
    {
    }

    public function normalize(mixed $value): mixed
    {
        if (is_string($value)) {
            try {
                $value = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $exception) {
                throw new InvalidArgumentException('Cannot normalize invalid JSON.', 0, $exception);
            }
        }

        if (!is_array($value) && !is_scalar($value) && $value !== null) {
            throw new InvalidArgumentException('JSON value must be a JSON string, array, scalar, or null.');
        }

        $value = $this->removeIgnoredValues($value);

        return $this->sortAssociativeKeys($value);
    }

    private function removeIgnoredValues(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }

        foreach ($this->ignoredPaths as $pattern) {
            $segments = array_values(array_filter(explode('.', trim($pattern, '.')), static fn (string $segment): bool => $segment !== ''));

            if ($segments !== []) {
                $this->removePath($value, $segments);
            }
        }

        return $value;
    }

    /**
     * @param array<mixed> $value
     * @param list<string> $segments
     */
    private function removePath(array &$value, array $segments): void
    {
        $segment = array_shift($segments);

        if ($segment === null) {
            return;
        }

        foreach (array_keys($value) as $key) {
            if ($segment !== '*' && (string) $key !== $segment) {
                continue;
            }

            if ($segments === []) {
                unset($value[$key]);
                continue;
            }

            if (is_array($value[$key])) {
                $this->removePath($value[$key], $segments);
            }
        }

        if (array_is_list($value)) {
            $value = array_values($value);
        }
    }

    private function sortAssociativeKeys(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }

        foreach ($value as $key => $item) {
            $value[$key] = $this->sortAssociativeKeys($item);
        }

        if (!array_is_list($value)) {
            ksort($value, SORT_STRING);
        }

        return $value;
    }
}

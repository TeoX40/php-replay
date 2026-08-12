<?php

declare(strict_types=1);

namespace PhpReplay\Normalize;

use InvalidArgumentException;

final readonly class HeaderNormalizer implements NormalizerInterface
{
    /** @var array<string, true> */
    private array $ignoredHeaders;

    /**
     * @param list<string> $ignoredHeaders
     */
    public function __construct(array $ignoredHeaders = [])
    {
        $normalized = [];
        foreach ($ignoredHeaders as $header) {
            $normalized[strtolower(trim($header))] = true;
        }

        $this->ignoredHeaders = $normalized;
    }

    /**
     * @return array<string, string|list<string>>
     */
    public function normalize(mixed $value): array
    {
        if (!is_array($value)) {
            throw new InvalidArgumentException('Headers must be an array.');
        }

        $headers = [];
        foreach ($value as $name => $headerValue) {
            $normalizedName = strtolower(trim((string) $name));
            if ($normalizedName === '' || isset($this->ignoredHeaders[$normalizedName])) {
                continue;
            }

            $values = is_array($headerValue) ? $headerValue : [$headerValue];
            $values = array_map(static fn (mixed $item): string => trim((string) $item), array_values($values));

            if (isset($headers[$normalizedName])) {
                $existing = is_array($headers[$normalizedName]) ? $headers[$normalizedName] : [$headers[$normalizedName]];
                $values = [...$existing, ...$values];
            }

            $headers[$normalizedName] = count($values) === 1 ? $values[0] : $values;
        }

        ksort($headers, SORT_STRING);

        return $headers;
    }
}

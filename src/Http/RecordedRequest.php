<?php

declare(strict_types=1);

namespace PhpReplay\Http;

use InvalidArgumentException;

final readonly class RecordedRequest
{
    /**
     * @param array<string, mixed> $query
     * @param array<string, string|list<string>> $headers
     */
    public function __construct(
        public string $method,
        public string $uri,
        public array $query = [],
        public array $headers = [],
        public mixed $body = null,
    ) {
        if ($method === '' || preg_match('/^[A-Z]+$/D', $method) !== 1) {
            throw new InvalidArgumentException('The request method must contain uppercase ASCII letters only.');
        }

        if (
            $uri === ''
            || $uri[0] !== '/'
            || str_starts_with($uri, '//')
            || str_contains($uri, '?')
            || str_contains($uri, '\\')
            || preg_match('/[\x00-\x20\x7f]/', $uri) === 1
            || parse_url($uri, PHP_URL_SCHEME) !== null
            || parse_url($uri, PHP_URL_HOST) !== null
            || parse_url($uri, PHP_URL_FRAGMENT) !== null
        ) {
            throw new InvalidArgumentException('The request URI must be a relative HTTP path beginning with "/".');
        }

        self::assertStringKeyedArray($query, 'query');
        self::assertHeaders($headers);
    }

    /** @param array<mixed> $value */
    private static function assertStringKeyedArray(array $value, string $label): void
    {
        foreach (array_keys($value) as $key) {
            if (!is_string($key)) {
                throw new InvalidArgumentException(sprintf('Request %s keys must be strings.', $label));
            }
        }
    }

    /** @param array<mixed> $headers */
    private static function assertHeaders(array $headers): void
    {
        self::assertStringKeyedArray($headers, 'header');

        foreach ($headers as $name => $value) {
            if ($name === '' || preg_match("/^[!#$%&'*+.^_`|~0-9A-Za-z-]+$/D", $name) !== 1) {
                throw new InvalidArgumentException(sprintf('Invalid request header name "%s".', $name));
            }

            if (is_string($value)) {
                self::assertHeaderValue($name, $value);
                continue;
            }

            if (!is_array($value) || !array_is_list($value)) {
                throw new InvalidArgumentException(sprintf('Request header "%s" must be a string or list of strings.', $name));
            }

            foreach ($value as $item) {
                if (!is_string($item)) {
                    throw new InvalidArgumentException(sprintf('Request header "%s" must contain strings only.', $name));
                }

                self::assertHeaderValue($name, $item);
            }
        }
    }

    private static function assertHeaderValue(string $name, string $value): void
    {
        if (str_contains($value, "\r") || str_contains($value, "\n") || str_contains($value, "\0")) {
            throw new InvalidArgumentException(sprintf('Request header "%s" contains forbidden control characters.', $name));
        }
    }
}

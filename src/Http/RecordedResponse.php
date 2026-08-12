<?php

declare(strict_types=1);

namespace PhpReplay\Http;

use InvalidArgumentException;

final readonly class RecordedResponse
{
    /** @param array<string, string|list<string>> $headers */
    public function __construct(
        public int $status,
        public array $headers = [],
        public mixed $body = null,
    ) {
        if ($status < 100 || $status > 599) {
            throw new InvalidArgumentException('The response status must be between 100 and 599.');
        }

        foreach ($headers as $name => $value) {
            if (!is_string($name) || $name === '' || preg_match("/^[!#$%&'*+.^_`|~0-9A-Za-z-]+$/D", $name) !== 1) {
                throw new InvalidArgumentException('Response header names must be valid strings.');
            }

            if (is_string($value)) {
                self::assertHeaderValue($name, $value);
                continue;
            }

            if (!is_array($value) || !array_is_list($value)) {
                throw new InvalidArgumentException(sprintf('Response header "%s" must be a string or list of strings.', $name));
            }

            foreach ($value as $item) {
                if (!is_string($item)) {
                    throw new InvalidArgumentException(sprintf('Response header "%s" must contain strings only.', $name));
                }

                self::assertHeaderValue($name, $item);
            }
        }
    }

    private static function assertHeaderValue(string $name, string $value): void
    {
        if (str_contains($value, "\r") || str_contains($value, "\n") || str_contains($value, "\0")) {
            throw new InvalidArgumentException(sprintf('Response header "%s" contains forbidden control characters.', $name));
        }
    }
}

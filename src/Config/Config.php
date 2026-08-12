<?php

declare(strict_types=1);

namespace PhpReplay\Config;

use InvalidArgumentException;

final readonly class Config
{
    /** @param list<string> $methods @param list<string> $ignoreHeaders @param list<string> $redactHeaders @param list<string> $redactFields @param list<string> $ignoreJson */
    public function __construct(
        public string $baseUrl = 'http://127.0.0.1:8000',
        public string $storage = '.replay',
        public array $methods = ['GET', 'HEAD'],
        public array $ignoreHeaders = ['date', 'set-cookie', 'server-timing', 'x-request-id'],
        public array $redactHeaders = ['authorization', 'proxy-authorization', 'cookie', 'x-api-key'],
        public array $redactFields = ['password', 'password_confirmation', 'token', 'access_token', 'refresh_token', 'secret', 'api_key'],
        public array $ignoreJson = ['*.created_at', '*.updated_at'],
    ) {
        $parts = parse_url($this->baseUrl);
        if (!is_array($parts) || !isset($parts['scheme'], $parts['host']) || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            throw new InvalidArgumentException('The base_url must be an absolute HTTP(S) URL.');
        }

        if ($this->storage === '') {
            throw new InvalidArgumentException('The storage path must not be empty.');
        }

        foreach ($this->methods as $method) {
            if ($method === '' || preg_match('/^[A-Z]+$/D', $method) !== 1) {
                throw new InvalidArgumentException('Configured methods must contain uppercase ASCII letters only.');
            }
        }
    }

    /** @param array<string, mixed> $values */
    public static function fromArray(array $values): self
    {
        $defaults = new self();

        return new self(
            self::stringValue($values, 'base_url', $defaults->baseUrl),
            self::stringValue($values, 'storage', $defaults->storage),
            array_map('strtoupper', self::stringList($values, 'methods', $defaults->methods)),
            self::stringList($values, 'ignore_headers', $defaults->ignoreHeaders),
            self::stringList($values, 'redact_headers', $defaults->redactHeaders),
            self::stringList($values, 'redact_fields', $defaults->redactFields),
            self::stringList($values, 'ignore_json', $defaults->ignoreJson),
        );
    }

    /** @param array<string, mixed> $values */
    private static function stringValue(array $values, string $key, string $default): string
    {
        $value = $values[$key] ?? $default;
        if (!is_string($value)) {
            throw new InvalidArgumentException(sprintf('Configuration key "%s" must be a string.', $key));
        }

        return $value;
    }

    /** @param array<string, mixed> $values @param list<string> $default @return list<string> */
    private static function stringList(array $values, string $key, array $default): array
    {
        $value = $values[$key] ?? $default;
        if (!is_array($value) || !array_is_list($value)) {
            throw new InvalidArgumentException(sprintf('Configuration key "%s" must be a list of strings.', $key));
        }

        foreach ($value as $item) {
            if (!is_string($item)) {
                throw new InvalidArgumentException(sprintf('Configuration key "%s" must be a list of strings.', $key));
            }
        }

        return $value;
    }
}

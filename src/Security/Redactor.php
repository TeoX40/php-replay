<?php

declare(strict_types=1);

namespace PhpReplay\Security;

use PhpReplay\Http\RecordedRequest;

final readonly class Redactor
{
    public const REDACTED = '[REDACTED]';

    /** @var array<string, true> */
    private array $headerNames;

    /** @var array<string, true> */
    private array $fieldNames;

    /**
     * @param list<string> $headerNames
     * @param list<string> $fieldNames
     */
    public function __construct(
        array $headerNames = ['authorization', 'cookie', 'proxy-authorization', 'x-api-key'],
        array $fieldNames = ['password', 'password_confirmation', 'token', 'access_token', 'refresh_token', 'secret', 'api_key'],
    ) {
        $this->headerNames = $this->lookup($headerNames);
        $this->fieldNames = $this->lookup($fieldNames);
    }

    public function redactRequest(RecordedRequest $request): RecordedRequest
    {
        return new RecordedRequest(
            $request->method,
            $request->uri,
            $request->query,
            $this->redactHeaders($request->headers),
            $this->redactBody($request->body),
        );
    }

    /**
     * @param array<string, string|list<string>> $headers
     * @return array<string, string|list<string>>
     */
    public function redactHeaders(array $headers): array
    {
        foreach ($headers as $name => &$value) {
            if (isset($this->headerNames[strtolower($name)])) {
                $value = self::REDACTED;
            }
        }
        unset($value);

        return $headers;
    }

    public function redactBody(mixed $body): mixed
    {
        if (!is_array($body)) {
            return $body;
        }

        foreach ($body as $key => &$value) {
            if (is_string($key) && isset($this->fieldNames[strtolower($key)])) {
                $value = self::REDACTED;
                continue;
            }

            $value = $this->redactBody($value);
        }
        unset($value);

        return $body;
    }

    /** @param list<string> $names
     *  @return array<string, true>
     */
    private function lookup(array $names): array
    {
        $lookup = [];
        foreach ($names as $name) {
            $lookup[strtolower($name)] = true;
        }

        return $lookup;
    }
}

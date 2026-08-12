<?php

declare(strict_types=1);

namespace PhpReplay\Security;

use PhpReplay\Http\RecordedRequest;
use PhpReplay\Http\RecordedResponse;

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
            $this->redactBody($request->query),
            $this->redactHeaders($request->headers),
            $this->redactPayload($request->body, $request->headers),
        );
    }

    public function redactResponse(RecordedResponse $response): RecordedResponse
    {
        $headers = $this->redactHeaders($response->headers, ['set-cookie']);

        return new RecordedResponse(
            $response->status,
            $headers,
            $this->redactPayload($response->body, $response->headers),
        );
    }

    /**
     * @param array<string, string|list<string>> $headers
     * @return array<string, string|list<string>>
     */
    public function redactHeaders(array $headers, array $additionalNames = []): array
    {
        $names = $this->headerNames + $this->lookup($additionalNames);
        foreach ($headers as $name => &$value) {
            if (isset($names[strtolower($name)])) {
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

    /** @param array<string, string|list<string>> $headers */
    private function redactPayload(mixed $body, array $headers): mixed
    {
        if (!is_string($body) || $body === '') {
            return $this->redactBody($body);
        }

        $contentType = $this->contentType($headers);
        if (preg_match('~(?:application|text)/(?:[^;]+\+)?json(?:;|$)~i', $contentType) === 1) {
            try {
                $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

                return $this->redactBody($decoded);
            } catch (\JsonException) {
                return $body;
            }
        }

        if (str_starts_with(strtolower($contentType), 'application/x-www-form-urlencoded')) {
            parse_str($body, $decoded);

            return $this->redactBody($decoded);
        }

        return $body;
    }

    /** @param array<string, string|list<string>> $headers */
    private function contentType(array $headers): string
    {
        foreach ($headers as $name => $value) {
            if (strtolower($name) === 'content-type') {
                return is_array($value) ? (string) ($value[0] ?? '') : $value;
            }
        }

        return '';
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

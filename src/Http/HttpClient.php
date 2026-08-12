<?php

declare(strict_types=1);

namespace PhpReplay\Http;

use InvalidArgumentException;
use Symfony\Component\HttpClient\HttpClient as SymfonyHttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface as SymfonyHttpClientInterface;

final class HttpClient implements ReplayHttpClientInterface
{
    private const UNSAFE_REPLAY_HEADERS = [
        'connection',
        'content-length',
        'host',
        'keep-alive',
        'proxy-authenticate',
        'proxy-authorization',
        'te',
        'trailer',
        'transfer-encoding',
        'upgrade',
    ];

    private readonly SymfonyHttpClientInterface $client;

    public function __construct(private readonly string $baseUrl, ?SymfonyHttpClientInterface $client = null)
    {
        $parts = parse_url($baseUrl);
        if (!is_array($parts) || !isset($parts['scheme'], $parts['host']) || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            throw new InvalidArgumentException('The base URL must be an absolute HTTP(S) URL.');
        }

        $this->client = $client ?? SymfonyHttpClient::create();
    }

    public function send(RecordedRequest $request): RecordedResponse
    {
        if ($request->uri === '' || $request->uri[0] !== '/' || str_starts_with($request->uri, '//') || str_contains($request->uri, '?') || parse_url($request->uri, PHP_URL_HOST) !== null) {
            throw new InvalidArgumentException('Recorded request URI must be relative and start with "/".');
        }

        $options = [
            'headers' => $this->replayHeaders($request->headers),
            'query' => $request->query,
            // A recording must never redirect replay traffic to another host.
            'max_redirects' => 0,
        ];
        if ($request->body !== null) {
            $contentType = $this->contentType($request->headers);
            if (is_array($request->body) && str_contains($contentType, 'application/json')) {
                $options['json'] = $request->body;
            } elseif (is_array($request->body)) {
                $options['body'] = $request->body;
            } elseif (is_scalar($request->body) || $request->body instanceof \Stringable) {
                $options['body'] = (string) $request->body;
            } else {
                throw new InvalidArgumentException('Recorded request body must be scalar, stringable, array, or null.');
            }
        }

        $response = $this->client->request($request->method, rtrim($this->baseUrl, '/') . $request->uri, $options);

        return new RecordedResponse($response->getStatusCode(), $response->getHeaders(false), $response->getContent(false));
    }

    /** @param array<string, mixed> $headers */
    private function contentType(array $headers): string
    {
        foreach ($headers as $name => $value) {
            if (strtolower((string) $name) === 'content-type') {
                return strtolower(is_array($value) ? (string) reset($value) : (string) $value);
            }
        }

        return '';
    }

    /**
     * @param array<string, string|list<string>> $headers
     * @return array<string, string|list<string>>
     */
    private function replayHeaders(array $headers): array
    {
        return array_filter(
            $headers,
            static function (string|array $value, string $name): bool {
                if (in_array(strtolower($name), self::UNSAFE_REPLAY_HEADERS, true)) {
                    return false;
                }

                $values = is_array($value) ? $value : [$value];

                if (strtolower($name) === 'content-type') {
                    foreach ($values as $item) {
                        if (str_starts_with(strtolower($item), 'multipart/form-data')) {
                            return false;
                        }
                    }
                }

                return !in_array('[REDACTED]', $values, true);
            },
            ARRAY_FILTER_USE_BOTH,
        );
    }
}

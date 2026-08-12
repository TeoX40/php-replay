<?php

declare(strict_types=1);

namespace PhpReplay\Http;

use InvalidArgumentException;
use Symfony\Component\HttpClient\HttpClient as SymfonyHttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface as SymfonyHttpClientInterface;

final class HttpClient implements ReplayHttpClientInterface
{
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
        if ($request->uri === '' || $request->uri[0] !== '/' || str_starts_with($request->uri, '//') || parse_url($request->uri, PHP_URL_HOST) !== null) {
            throw new InvalidArgumentException('Recorded request URI must be relative and start with "/".');
        }

        $options = [
            'headers' => $request->headers,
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
}

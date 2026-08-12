<?php

declare(strict_types=1);

namespace PhpReplay\Tests\Unit\Http;

use PhpReplay\Http\HttpClient;
use PhpReplay\Http\RecordedRequest;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class HttpClientTest extends TestCase
{
    public function testSendsJsonRequestToTrustedBaseUrl(): void
    {
        $mock = new MockHttpClient(function (string $method, string $url, array $options): MockResponse {
            self::assertSame('POST', $method);
            self::assertSame('https://example.test/api/items?page=2', $url);
            self::assertSame(['page' => '2'], $options['query']);
            self::assertSame(0, $options['max_redirects']);
            self::assertJsonStringEqualsJsonString('{"name":"chair"}', $options['body']);

            return new MockResponse('{"ok":true}', ['http_code' => 201, 'response_headers' => ['content-type: application/json']]);
        });
        $client = new HttpClient('https://example.test/api', $mock);

        $response = $client->send(new RecordedRequest(
            'POST',
            '/items',
            ['page' => '2'],
            ['content-type' => 'application/json'],
            ['name' => 'chair'],
        ));

        self::assertSame(201, $response->status);
        self::assertSame('{"ok":true}', $response->body);
    }
}

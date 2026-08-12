<?php

declare(strict_types=1);

namespace PhpReplay\Tests\Unit\Integration;

use PhpReplay\Integration\HttpFoundationConverter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class HttpFoundationConverterTest extends TestCase
{
    public function testConvertsJsonRequestAndResponseToDomainObjects(): void
    {
        $converter = new HttpFoundationConverter();
        $request = Request::create(
            '/api/orders?page=2',
            'POST',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer secret'],
            '{"product_id":15}',
        );

        $recordedRequest = $converter->request($request);
        $recordedResponse = $converter->response(new Response(
            '{"success":true,"id":10}',
            201,
            ['content-type' => 'application/json'],
        ));

        self::assertSame('/api/orders', $recordedRequest->uri);
        self::assertSame(['page' => '2'], $recordedRequest->query);
        self::assertSame(['product_id' => 15], $recordedRequest->body);
        self::assertSame(['success' => true, 'id' => 10], $recordedResponse?->body);
        self::assertSame(201, $recordedResponse?->status);
    }

    public function testConvertsFormBody(): void
    {
        $request = Request::create('/login', 'POST', ['email' => 'dev@example.test', 'password' => 'secret']);

        self::assertSame(
            ['email' => 'dev@example.test', 'password' => 'secret'],
            (new HttpFoundationConverter())->request($request)->body,
        );
    }
}

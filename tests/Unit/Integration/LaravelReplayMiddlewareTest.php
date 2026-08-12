<?php

declare(strict_types=1);

namespace PhpReplay\Tests\Unit\Integration;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use PhpReplay\Integration\Laravel\ReplayMiddleware;
use PhpReplay\Recording\Recorder;
use PhpReplay\Tests\Support\InMemoryStorage;
use PHPUnit\Framework\TestCase;

final class LaravelReplayMiddlewareTest extends TestCase
{
    public function testRecordsLaravelRequestAndReturnsOriginalResponse(): void
    {
        $storage = new InMemoryStorage();
        $middleware = new ReplayMiddleware(new Recorder($storage), enabled: true);
        $request = Request::create('/orders?status=open', 'GET');
        $expectedResponse = new Response(['orders' => [1, 2]], 200, ['content-type' => 'application/json']);

        $actualResponse = $middleware->handle($request, static fn (): Response => $expectedResponse);

        self::assertSame($expectedResponse, $actualResponse);
        self::assertCount(1, $storage->recordings);
        self::assertSame('/orders', $storage->recordings[0]->request->uri);
        self::assertSame(['orders' => [1, 2]], $storage->recordings[0]->response->body);
    }

    public function testDoesNotRecordWhenDisabled(): void
    {
        $storage = new InMemoryStorage();
        $middleware = new ReplayMiddleware(new Recorder($storage), enabled: false);

        $middleware->handle(Request::create('/'), static fn (): Response => new Response('ok'));

        self::assertSame([], $storage->recordings);
    }
}

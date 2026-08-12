<?php

declare(strict_types=1);

namespace PhpReplay\Tests\Unit\Integration;

use PhpReplay\Recording\Recorder;
use PhpReplay\Integration\Symfony\ReplaySubscriber;
use PhpReplay\Tests\Support\InMemoryStorage;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class SymfonyReplaySubscriberTest extends TestCase
{
    public function testRecordsMainResponseWhenEnabledAndRedactsSecrets(): void
    {
        $storage = new InMemoryStorage();
        $subscriber = new ReplaySubscriber(new Recorder($storage), enabled: true);
        $request = Request::create('/profile', 'POST', ['password' => 'secret'], [], [], ['HTTP_AUTHORIZATION' => 'Bearer abc']);
        $subscriber->onResponse(new ResponseEvent($this->kernel(), $request, HttpKernelInterface::MAIN_REQUEST, new Response('ok')));

        self::assertCount(1, $storage->recordings);
        self::assertSame('[REDACTED]', $storage->recordings[0]->request->headers['authorization']);
        self::assertSame('[REDACTED]', $storage->recordings[0]->request->body['password']);
    }

    public function testDoesNotRecordSubRequests(): void
    {
        $storage = new InMemoryStorage();
        $subscriber = new ReplaySubscriber(new Recorder($storage), enabled: true);
        $request = Request::create('/fragment');
        $subscriber->onResponse(new ResponseEvent($this->kernel(), $request, HttpKernelInterface::SUB_REQUEST, new Response('fragment')));

        self::assertSame([], $storage->recordings);
    }

    private function kernel(): HttpKernelInterface
    {
        return new class implements HttpKernelInterface {
            public function handle(Request $request, int $type = self::MAIN_REQUEST, bool $catch = true): Response
            {
                return new Response();
            }
        };
    }
}

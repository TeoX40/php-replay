<?php

declare(strict_types=1);

namespace PhpReplay\Tests\Integration\Symfony;

use PhpReplay\Integration\Symfony\ReplaySubscriber;
use PhpReplay\Recording\Recorder;
use PhpReplay\Recording\Recording;
use PhpReplay\Storage\StorageInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Controller\ArgumentResolver;
use Symfony\Component\HttpKernel\Controller\ControllerResolver;
use Symfony\Component\HttpKernel\HttpKernel;

final class ReplaySubscriberKernelTest extends TestCase
{
    public function testEnabledSubscriberRecordsMainResponseThroughKernelLifecycle(): void
    {
        $storage = new SymfonyKernelMemoryStorage();
        $kernel = $this->kernel(new ReplaySubscriber(new Recorder($storage), enabled: true));
        $request = Request::create(
            '/profile?include=roles',
            'GET',
            server: ['HTTP_AUTHORIZATION' => 'Bearer secret'],
        );
        $request->attributes->set('_controller', static fn (): Response => new Response(
            '{"name":"Ada"}',
            Response::HTTP_OK,
            ['Content-Type' => 'application/json'],
        ));

        $response = $kernel->handle($request);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertCount(1, $storage->recordings);
        self::assertSame('GET', $storage->recordings[0]->request->method);
        self::assertSame('/profile', $storage->recordings[0]->request->uri);
        self::assertSame(['include' => 'roles'], $storage->recordings[0]->request->query);
        self::assertSame('[REDACTED]', $storage->recordings[0]->request->headers['authorization']);
        self::assertSame(Response::HTTP_OK, $storage->recordings[0]->response->status);
        self::assertSame(['name' => 'Ada'], $storage->recordings[0]->response->body);
    }

    public function testDisabledSubscriberDoesNotRecordThroughKernelLifecycle(): void
    {
        $storage = new SymfonyKernelMemoryStorage();
        $kernel = $this->kernel(new ReplaySubscriber(new Recorder($storage), enabled: false));
        $request = Request::create('/health');
        $request->attributes->set('_controller', static fn (): Response => new Response('ok'));

        self::assertSame('ok', $kernel->handle($request)->getContent());
        self::assertSame([], $storage->recordings);
    }

    private function kernel(ReplaySubscriber $subscriber): HttpKernel
    {
        $dispatcher = new EventDispatcher();
        $dispatcher->addSubscriber($subscriber);

        return new HttpKernel(
            $dispatcher,
            new ControllerResolver(),
            argumentResolver: new ArgumentResolver(),
        );
    }
}

final class SymfonyKernelMemoryStorage implements StorageInterface
{
    /** @var list<Recording> */
    public array $recordings = [];

    public function save(Recording $recording): void
    {
        $this->recordings[] = $recording;
    }

    public function all(): iterable
    {
        return $this->recordings;
    }
}

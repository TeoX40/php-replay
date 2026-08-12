<?php

declare(strict_types=1);

namespace PhpReplay\Tests\Integration\Laravel;

use PhpReplay\Integration\Laravel\ReplayMiddleware;
use PhpReplay\Recording\Recorder;

final class PhpReplayServiceProviderDisabledTest extends LaravelServiceProviderTestCase
{
    public function testProviderBootsAndBindsRecorderWithoutRegisteringMiddleware(): void
    {
        self::assertTrue($this->app->bound(Recorder::class));
        self::assertNotContains(ReplayMiddleware::class, $this->globalMiddleware());

        $this->get('/')->assertNotFound();

        self::assertSame([], glob($this->recordingDirectory.'/*.json') ?: []);
    }

    protected function recordingEnabled(): bool
    {
        return false;
    }
}

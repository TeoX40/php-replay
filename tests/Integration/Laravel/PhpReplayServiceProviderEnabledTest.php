<?php

declare(strict_types=1);

namespace PhpReplay\Tests\Integration\Laravel;

use PhpReplay\Integration\Laravel\ReplayMiddleware;
use PhpReplay\Recording\Recorder;

final class PhpReplayServiceProviderEnabledTest extends LaravelServiceProviderTestCase
{
    public function testProviderBootsBindsRecorderAndRecordsThroughGlobalMiddleware(): void
    {
        self::assertTrue($this->app->bound(Recorder::class));
        self::assertSame($this->app->make(Recorder::class), $this->app->make(Recorder::class));

        self::assertContains(ReplayMiddleware::class, $this->globalMiddleware());

        $this->get('/')->assertNotFound();

        $recordings = glob($this->recordingDirectory.'/*.json') ?: [];
        self::assertCount(1, $recordings);

        $recording = json_decode((string) file_get_contents($recordings[0]), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('GET', $recording['request']['method']);
        self::assertSame('/', $recording['request']['uri']);
        self::assertSame(404, $recording['response']['status']);
    }

    protected function recordingEnabled(): bool
    {
        return true;
    }
}

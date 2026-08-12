<?php

declare(strict_types=1);

namespace PhpReplay\Tests\Integration\Laravel;

use Orchestra\Testbench\TestCase;
use Illuminate\Contracts\Http\Kernel;
use PhpReplay\Integration\Laravel\PhpReplayServiceProvider;

abstract class LaravelServiceProviderTestCase extends TestCase
{
    protected string $recordingDirectory;

    private string|false $originalRecordEnvironment;

    protected function setUp(): void
    {
        $this->recordingDirectory = sys_get_temp_dir().'/php-replay-testbench-'.bin2hex(random_bytes(8));
        $this->originalRecordEnvironment = getenv('PHP_REPLAY_RECORD');
        putenv('PHP_REPLAY_RECORD='.$this->oppositeEnvironmentValue());

        parent::setUp();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        foreach (glob($this->recordingDirectory.'/*.json') ?: [] as $recording) {
            unlink($recording);
        }

        if (is_dir($this->recordingDirectory)) {
            rmdir($this->recordingDirectory);
        }

        if ($this->originalRecordEnvironment === false) {
            putenv('PHP_REPLAY_RECORD');
        } else {
            putenv('PHP_REPLAY_RECORD='.$this->originalRecordEnvironment);
        }
    }

    /** @return list<class-string> */
    protected function getPackageProviders($app): array
    {
        return [PhpReplayServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('php-replay.enabled', $this->recordingEnabled());
        $app['config']->set('php-replay.storage', $this->recordingDirectory);
    }

    /** @return list<class-string|string> */
    protected function globalMiddleware(): array
    {
        $property = new \ReflectionProperty($this->app->make(Kernel::class), 'middleware');

        return $property->getValue($this->app->make(Kernel::class));
    }

    abstract protected function recordingEnabled(): bool;

    private function oppositeEnvironmentValue(): string
    {
        return $this->recordingEnabled() ? '0' : '1';
    }
}

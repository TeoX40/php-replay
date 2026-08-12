<?php

declare(strict_types=1);

namespace PhpReplay\Integration\Laravel;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Support\ServiceProvider;
use PhpReplay\Recording\Recorder;
use PhpReplay\Security\Redactor;
use PhpReplay\Storage\JsonFileStorage;

final class PhpReplayServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom($this->configPath(), 'php-replay');

        $this->app->singleton(Recorder::class, function ($app): Recorder {
            $storage = (string) $app['config']->get('php-replay.storage', '.replay');
            $directory = $this->isAbsolutePath($storage) ? $storage : $app->basePath($storage);

            return new Recorder(
                new JsonFileStorage($directory),
                new Redactor(
                    (array) $app['config']->get('php-replay.redact_headers', []),
                    (array) $app['config']->get('php-replay.redact_fields', []),
                ),
            );
        });

        $this->app->singleton(ReplayMiddleware::class, function ($app): ReplayMiddleware {
            return new ReplayMiddleware(
                $app->make(Recorder::class),
                enabled: (bool) $app['config']->get('php-replay.enabled', false),
            );
        });
    }

    public function boot(Kernel $kernel): void
    {
        $this->publishes([$this->configPath() => $this->app->configPath('php-replay.php')], 'php-replay-config');

        if ((bool) $this->app['config']->get('php-replay.enabled', false)) {
            $kernel->prependMiddleware(ReplayMiddleware::class);
        }
    }

    private function configPath(): string
    {
        return dirname(__DIR__, 3).'/config/php-replay.php';
    }

    private function isAbsolutePath(string $path): bool
    {
        return str_starts_with($path, '/') || preg_match('~^[A-Za-z]:[\\\\/]~', $path) === 1;
    }
}

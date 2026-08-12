<?php

declare(strict_types=1);

namespace PhpReplay\Tests\Unit\Config;

use PhpReplay\Config\ConfigLoader;
use PHPUnit\Framework\TestCase;

final class ConfigLoaderTest extends TestCase
{
    public function testMissingFileUsesSafeDefaults(): void
    {
        $config = (new ConfigLoader())->load(sys_get_temp_dir() . '/php-replay-does-not-exist-' . bin2hex(random_bytes(4)) . '.php');

        self::assertSame('http://127.0.0.1:8000', $config->baseUrl);
        self::assertSame('.replay', $config->storage);
        self::assertSame(['GET', 'HEAD'], $config->methods);
        self::assertContains('authorization', $config->redactHeaders);
        self::assertContains('proxy-authorization', $config->redactHeaders);
        self::assertContains('date', $config->ignoreHeaders);
    }

    public function testFileOverridesOnlySpecifiedValues(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'php-replay-config-');
        self::assertIsString($path);
        file_put_contents($path, "<?php return ['base_url' => 'https://example.test/app', 'ignore_headers' => []];");

        try {
            $config = (new ConfigLoader())->load($path);
        } finally {
            unlink($path);
        }

        self::assertSame('https://example.test/app', $config->baseUrl);
        self::assertSame([], $config->ignoreHeaders);
        self::assertSame('.replay', $config->storage);
    }
}

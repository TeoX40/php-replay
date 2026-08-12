<?php

declare(strict_types=1);

namespace PhpReplay\Tests\Unit\Storage;

use PhpReplay\Http\RecordedRequest;
use PhpReplay\Http\RecordedResponse;
use PhpReplay\Recording\Recording;
use PhpReplay\Storage\JsonFileStorage;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;

final class JsonFileStorageDomainTest extends TestCase
{
    /** @var list<string> */
    private array $directories = [];

    protected function tearDown(): void
    {
        foreach ($this->directories as $directory) {
            foreach (glob($directory . '/*') ?: [] as $file) {
                unlink($file);
            }
            rmdir($directory);
        }
    }

    public function testSavesWithoutOverwritingAndLoadsInFilenameOrder(): void
    {
        $storage = new JsonFileStorage($directory = $this->temporaryDirectory());
        $first = $this->recording('../ First / unsafe');
        $second = $this->recording('second');

        $storage->save($first);
        $storage->save($second);

        self::assertSame(['001-first-unsafe.json', '002-second.json'], array_map('basename', glob($directory . '/*.json') ?: []));
        self::assertEquals([$first, $second], iterator_to_array($storage->all(), false));
        if (DIRECTORY_SEPARATOR === '/') {
            self::assertSame(0600, fileperms($directory.'/001-first-unsafe.json') & 0777);
        }
    }

    public function testFailsClosedOnInvalidJson(): void
    {
        $directory = $this->temporaryDirectory();
        file_put_contents($directory . '/001-invalid.json', '{');

        $this->expectException(UnexpectedValueException::class);
        iterator_to_array((new JsonFileStorage($directory))->all());
    }

    private function temporaryDirectory(): string
    {
        $directory = sys_get_temp_dir() . '/php-replay-' . bin2hex(random_bytes(8));
        mkdir($directory, 0700);
        $this->directories[] = $directory;

        return $directory;
    }

    private function recording(string $name): Recording
    {
        return new Recording($name, new RecordedRequest('GET', '/'), new RecordedResponse(200));
    }
}

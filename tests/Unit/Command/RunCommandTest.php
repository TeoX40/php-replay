<?php

declare(strict_types=1);

namespace PhpReplay\Tests\Unit\Command;

use PhpReplay\Command\RunCommand;
use PhpReplay\Compare\Comparator;
use PhpReplay\Http\RecordedRequest;
use PhpReplay\Http\RecordedResponse;
use PhpReplay\Http\ReplayHttpClientInterface;
use PhpReplay\Recording\Recording;
use PhpReplay\Replay\Replayer;
use PhpReplay\Replay\ReplayRunner;
use PhpReplay\Storage\StorageInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class RunCommandTest extends TestCase
{
    public function testReturnsOneAndPrintsFailureWhenBehaviorChanged(): void
    {
        $recording = new Recording('homepage', new RecordedRequest('GET', '/'), new RecordedResponse(200, [], 'old'));
        $storage = new class ($recording) implements StorageInterface {
            public function __construct(private Recording $recording) {}
            public function save(Recording $recording): void {}
            public function all(): iterable { yield $this->recording; }
        };
        $client = new class implements ReplayHttpClientInterface {
            public function send(RecordedRequest $request): RecordedResponse { return new RecordedResponse(500, [], 'new'); }
        };
        $runner = new ReplayRunner($storage, new Replayer($client, new Comparator()));
        $tester = new CommandTester(new RunCommand($runner));

        self::assertSame(1, $tester->execute([]));
        self::assertStringContainsString('FAIL homepage', $tester->getDisplay());
        self::assertStringContainsString('status_changed', $tester->getDisplay());
        self::assertStringContainsString('0 passed, 1 failed', $tester->getDisplay());
    }

    public function testReportsUnsafeRecordingsAsSkipped(): void
    {
        $recording = new Recording('submit', new RecordedRequest('POST', '/submit'), new RecordedResponse(200));
        $storage = new class ($recording) implements StorageInterface {
            public function __construct(private Recording $recording) {}
            public function save(Recording $recording): void {}
            public function all(): iterable { yield $this->recording; }
        };
        $client = new class implements ReplayHttpClientInterface {
            public function send(RecordedRequest $request): RecordedResponse { self::fail('Skipped request must not be sent.'); }
        };
        $tester = new CommandTester(new RunCommand(new ReplayRunner($storage, new Replayer($client, new Comparator()))));

        self::assertSame(0, $tester->execute([]));
        self::assertStringContainsString('1 unsafe recording(s) skipped', $tester->getDisplay());
        self::assertStringNotContainsString('No recordings found', $tester->getDisplay());
    }

    public function testTruncatesLargeBodyDifferences(): void
    {
        $recording = new Recording('large', new RecordedRequest('GET', '/large'), new RecordedResponse(200, [], str_repeat('a', 1000)));
        $storage = new class ($recording) implements StorageInterface {
            public function __construct(private Recording $recording) {}
            public function save(Recording $recording): void {}
            public function all(): iterable { yield $this->recording; }
        };
        $client = new class implements ReplayHttpClientInterface {
            public function send(RecordedRequest $request): RecordedResponse { return new RecordedResponse(200, [], str_repeat('b', 1000)); }
        };
        $tester = new CommandTester(new RunCommand(new ReplayRunner($storage, new Replayer($client, new Comparator()))));

        $tester->execute([]);

        self::assertStringContainsString('… (truncated)', $tester->getDisplay());
        self::assertLessThan(1500, strlen($tester->getDisplay()));
    }

    public function testEscapesControlCharactersInDifferencePaths(): void
    {
        $recording = new Recording('json', new RecordedRequest('GET', '/json'), new RecordedResponse(200, ['content-type' => 'application/json'], []));
        $storage = new class ($recording) implements StorageInterface {
            public function __construct(private Recording $recording) {}
            public function save(Recording $recording): void {}
            public function all(): iterable { yield $this->recording; }
        };
        $client = new class implements ReplayHttpClientInterface {
            public function send(RecordedRequest $request): RecordedResponse
            {
                return new RecordedResponse(200, ['content-type' => 'application/json'], ["\e[31msecret" => true]);
            }
        };
        $tester = new CommandTester(new RunCommand(new ReplayRunner($storage, new Replayer($client, new Comparator()))));

        $tester->execute([]);

        self::assertStringContainsString('\\u001b[31msecret', $tester->getDisplay());
        self::assertStringNotContainsString("\e[31m", $tester->getDisplay());
    }

    public function testNeverPrintsFreshResponseSecrets(): void
    {
        $recording = new Recording('api', new RecordedRequest('GET', '/api'), new RecordedResponse(200, ['content-type' => 'application/json'], ['ok' => true]));
        $storage = new class ($recording) implements StorageInterface {
            public function __construct(private Recording $recording) {}
            public function save(Recording $recording): void {}
            public function all(): iterable { yield $this->recording; }
        };
        $client = new class implements ReplayHttpClientInterface {
            public function send(RecordedRequest $request): RecordedResponse
            {
                return new RecordedResponse(200, ['content-type' => 'application/json'], ['ok' => true, 'access_token' => 'fresh-secret']);
            }
        };
        $tester = new CommandTester(new RunCommand(new ReplayRunner($storage, new Replayer($client, new Comparator()))));

        $tester->execute([]);

        self::assertStringContainsString('[REDACTED]', $tester->getDisplay());
        self::assertStringNotContainsString('fresh-secret', $tester->getDisplay());
    }
}

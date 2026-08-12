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
}

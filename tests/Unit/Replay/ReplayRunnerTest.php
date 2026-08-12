<?php

declare(strict_types=1);

namespace PhpReplay\Tests\Unit\Replay;

use PhpReplay\Compare\Comparator;
use PhpReplay\Http\RecordedRequest;
use PhpReplay\Http\RecordedResponse;
use PhpReplay\Http\ReplayHttpClientInterface;
use PhpReplay\Recording\Recording;
use PhpReplay\Replay\Replayer;
use PhpReplay\Replay\ReplayRunner;
use PhpReplay\Storage\StorageInterface;
use PHPUnit\Framework\TestCase;

final class ReplayRunnerTest extends TestCase
{
    public function testReplaysEveryRecordingAndReturnsStructuredResults(): void
    {
        $recordings = [
            new Recording('same', new RecordedRequest('GET', '/same'), new RecordedResponse(200, [], 'ok')),
            new Recording('changed', new RecordedRequest('GET', '/changed'), new RecordedResponse(200, [], 'old')),
        ];
        $storage = new class ($recordings) implements StorageInterface {
            public function __construct(private array $recordings) {}
            public function save(Recording $recording): void {}
            public function all(): iterable { return $this->recordings; }
        };
        $client = new class implements ReplayHttpClientInterface {
            public function send(RecordedRequest $request): RecordedResponse
            {
                return new RecordedResponse(200, [], $request->uri === '/same' ? 'ok' : 'new');
            }
        };

        $results = (new ReplayRunner($storage, new Replayer($client, new Comparator())))->run();

        self::assertCount(2, $results);
        self::assertTrue($results[0]->passed());
        self::assertFalse($results[1]->passed());
        self::assertSame('body_changed', $results[1]->comparison->differences[0]->type);
    }

    public function testSkipsUnsafeMethodsByDefault(): void
    {
        $recording = new Recording('submit', new RecordedRequest('POST', '/submit'), new RecordedResponse(200));
        $storage = new class ($recording) implements StorageInterface {
            public function __construct(private Recording $recording) {}
            public function save(Recording $recording): void {}
            public function all(): iterable { yield $this->recording; }
        };
        $client = new class implements ReplayHttpClientInterface {
            public function send(RecordedRequest $request): RecordedResponse
            {
                self::fail('Unsafe request must not be sent by default.');
            }
        };

        $runner = new ReplayRunner($storage, new Replayer($client, new Comparator()));

        self::assertSame([], $runner->run());
        self::assertSame(1, $runner->skippedCount());
    }

    public function testRedactsFreshResponseSecretsBeforeComparisonAndReporting(): void
    {
        $recording = new Recording(
            'profile',
            new RecordedRequest('GET', '/profile'),
            new RecordedResponse(200, ['content-type' => 'application/json'], ['ok' => true]),
        );
        $storage = new class ($recording) implements StorageInterface {
            public function __construct(private Recording $recording) {}
            public function save(Recording $recording): void {}
            public function all(): iterable { yield $this->recording; }
        };
        $client = new class implements ReplayHttpClientInterface {
            public function send(RecordedRequest $request): RecordedResponse
            {
                return new RecordedResponse(
                    200,
                    ['content-type' => 'application/json', 'set-cookie' => 'session=secret'],
                    ['ok' => true, 'access_token' => 'fresh-secret'],
                );
            }
        };

        $result = (new ReplayRunner($storage, new Replayer($client, new Comparator())))->run()[0];

        self::assertSame('[REDACTED]', $result->actualResponse->headers['set-cookie']);
        self::assertSame('[REDACTED]', $result->actualResponse->body['access_token']);
        self::assertSame('[REDACTED]', $result->comparison->differences[0]->actual);
    }
}

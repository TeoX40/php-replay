<?php

declare(strict_types=1);

namespace PhpReplay\Tests\Unit\Domain;

use DateTimeImmutable;
use PhpReplay\Http\RecordedRequest;
use PhpReplay\Http\RecordedResponse;
use PhpReplay\Recording\Recording;
use PhpReplay\Recording\RecordingSerializer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;

final class RecordingSerializerTest extends TestCase
{
    public function testRoundTripsARecording(): void
    {
        $serializer = new RecordingSerializer();
        $recording = new Recording(
            'create-order',
            new RecordedRequest('POST', '/api/orders?dry=1', ['dry' => '1'], ['Content-Type' => 'application/json'], ['product_id' => 15]),
            new RecordedResponse(201, ['Content-Type' => 'application/json'], ['id' => 42]),
            new DateTimeImmutable('2026-08-12T19:30:00+02:00'),
        );

        $copy = $serializer->decode($serializer->encode($recording));

        self::assertEquals($recording, $copy);
    }

    #[DataProvider('invalidRecordings')]
    public function testRejectsInvalidRecordingJson(string $json): void
    {
        $this->expectException(UnexpectedValueException::class);
        (new RecordingSerializer())->decode($json);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidRecordings(): iterable
    {
        yield 'malformed JSON' => ['{'];
        yield 'array root' => ['[]'];
        yield 'missing version' => ['{"name":"x"}'];
        yield 'external request URI' => ['{"version":1,"name":"x","request":{"method":"GET","uri":"https://evil.example/"},"response":{"status":200}}'];
        yield 'wrong status type' => ['{"version":1,"name":"x","request":{"method":"GET","uri":"/"},"response":{"status":"200"}}'];
    }

    public function testRequestRejectsAbsoluteAndProtocolRelativeUris(): void
    {
        foreach (['https://evil.example/path', '//evil.example/path', '/path#fragment'] as $uri) {
            try {
                new RecordedRequest('GET', $uri);
                self::fail(sprintf('URI "%s" should be rejected.', $uri));
            } catch (\InvalidArgumentException) {
                self::addToAssertionCount(1);
            }
        }
    }
}

<?php

declare(strict_types=1);

namespace PhpReplay\Tests\Unit\Compare;

use PhpReplay\Compare\Comparator;
use PhpReplay\Compare\Difference;
use PhpReplay\Http\RecordedResponse;
use PhpReplay\Normalize\HeaderNormalizer;
use PhpReplay\Normalize\HtmlNormalizer;
use PhpReplay\Normalize\JsonNormalizer;
use PhpReplay\Normalize\TextNormalizer;
use PHPUnit\Framework\TestCase;

final class ComparatorTest extends TestCase
{
    public function testEquivalentJsonAndAdditionalHeaderPass(): void
    {
        $comparator = new Comparator(
            new JsonNormalizer(['meta.request_id']),
            new HtmlNormalizer(),
            new TextNormalizer(),
            new HeaderNormalizer(['date']),
        );

        $result = $comparator->compare(
            new RecordedResponse(200, ['Content-Type' => 'application/json'], '{"name":"Ada","meta":{"request_id":"old"}}'),
            new RecordedResponse(200, ['content-type' => 'application/json', 'Date' => 'now', 'X-New' => 'safe'], '{"meta":{"request_id":"new"},"name":"Ada"}'),
        );

        self::assertTrue($result->passed());
        self::assertSame([], $result->differences());
    }

    public function testItReportsStructuredStatusHeaderAndJsonDifferences(): void
    {
        $result = (new Comparator())->compare(
            new RecordedResponse(200, ['Content-Type' => 'application/json', 'X-Version' => '1'], '{"user":{"name":"Ada","active":true}}'),
            new RecordedResponse(500, ['Content-Type' => 'application/json'], '{"user":{"name":"Grace","id":10}}'),
        );

        self::assertFalse($result->isMatch());
        self::assertSame([
            Difference::STATUS_CHANGED,
            Difference::HEADER_MISSING,
            Difference::JSON_VALUE_MISSING,
            Difference::JSON_VALUE_CHANGED,
            Difference::JSON_VALUE_ADDED,
        ], array_map(static fn (Difference $difference): string => $difference->type, $result->differences));
        self::assertSame(['status', 'headers.x-version', 'user.active', 'user.name', 'user.id'], array_map(
            static fn (Difference $difference): string => $difference->path,
            $result->differences,
        ));
    }

    public function testStrictHeadersReportAdditionalActualHeader(): void
    {
        $comparator = new Comparator(
            new JsonNormalizer(),
            new HtmlNormalizer(),
            new TextNormalizer(),
            new HeaderNormalizer(),
            true,
        );

        $result = $comparator->compare(
            new RecordedResponse(200, [], 'same'),
            new RecordedResponse(200, ['X-Extra' => 'value'], 'same'),
        );

        self::assertSame(Difference::HEADER_ADDED, $result->differences[0]->type);
    }
}

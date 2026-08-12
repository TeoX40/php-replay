<?php

declare(strict_types=1);

namespace PhpReplay\Tests\Unit\Support;

use PhpReplay\Support\JsonPath;
use PHPUnit\Framework\TestCase;

final class JsonPathUtilityTest extends TestCase
{
    public function testRemovesExactAndWildcardPathsWithoutChangingArrayOrder(): void
    {
        $value = [
            'meta' => ['request_id' => 'dynamic', 'page' => 1],
            'data' => [
                ['id' => 10, 'name' => 'first'],
                ['id' => 20, 'name' => 'second'],
            ],
        ];

        $actual = JsonPath::removeMany($value, ['meta.request_id', 'data.*.id']);

        self::assertSame([
            'meta' => ['page' => 1],
            'data' => [['name' => 'first'], ['name' => 'second']],
        ], $actual);
    }

    public function testMissingPathsAreIgnored(): void
    {
        self::assertSame(['id' => 1], JsonPath::remove(['id' => 1], 'user.token'));
    }
}

<?php

declare(strict_types=1);

namespace PhpReplay\Tests\Unit\Normalize;

use InvalidArgumentException;
use PhpReplay\Normalize\JsonNormalizer;
use PHPUnit\Framework\TestCase;

final class JsonNormalizerTest extends TestCase
{
    public function testItSortsObjectKeysButPreservesListOrder(): void
    {
        $normalized = (new JsonNormalizer())->normalize('{"z":1,"items":[{"b":2,"a":1},{"d":4,"c":3}],"a":2}');

        self::assertSame([
            'a' => 2,
            'items' => [
                ['a' => 1, 'b' => 2],
                ['c' => 3, 'd' => 4],
            ],
            'z' => 1,
        ], $normalized);
    }

    public function testItRemovesExactAndWildcardPaths(): void
    {
        $normalizer = new JsonNormalizer(['request_id', 'data.*.id', '*.updated_at']);

        self::assertSame([
            'data' => [
                ['name' => 'first'],
                ['name' => 'second'],
            ],
            'meta' => [],
        ], $normalizer->normalize([
            'request_id' => 'dynamic',
            'meta' => ['updated_at' => 'dynamic'],
            'data' => [
                ['id' => 2, 'name' => 'first'],
                ['name' => 'second', 'id' => 1],
            ],
        ]));
    }

    public function testItRejectsInvalidJson(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new JsonNormalizer())->normalize('{broken');
    }
}

<?php

declare(strict_types=1);

namespace PhpReplay\Tests\Unit\Normalize;

use PhpReplay\Normalize\HeaderNormalizer;
use PHPUnit\Framework\TestCase;

final class HeaderNormalizerTest extends TestCase
{
    public function testNamesAreCaseInsensitiveAndIgnoredHeadersAreRemoved(): void
    {
        $normalizer = new HeaderNormalizer(['DATE', 'set-cookie']);

        self::assertSame([
            'content-type' => 'application/json',
            'x-tags' => ['one', 'two'],
        ], $normalizer->normalize([
            'Content-Type' => [' application/json '],
            'date' => 'today',
            'Set-Cookie' => 'secret',
            'X-Tags' => [' one ', 'two'],
        ]));
    }
}

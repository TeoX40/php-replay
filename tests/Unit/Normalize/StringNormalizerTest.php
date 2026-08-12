<?php

declare(strict_types=1);

namespace PhpReplay\Tests\Unit\Normalize;

use PhpReplay\Normalize\HtmlNormalizer;
use PhpReplay\Normalize\TextNormalizer;
use PHPUnit\Framework\TestCase;

final class StringNormalizerTest extends TestCase
{
    public function testHtmlLineEndingsAndWhitespaceBetweenTagsAreNormalized(): void
    {
        $normalizer = new HtmlNormalizer();

        self::assertSame('<main><p>Hello</p></main>', $normalizer->normalize("  <main>\r\n  <p>Hello</p> \r\n</main>\r\n"));
    }

    public function testTextLineEndingsTrailingWhitespaceAndFinalNewlineAreNormalized(): void
    {
        $normalizer = new TextNormalizer();

        self::assertSame("first\nsecond", $normalizer->normalize("first  \r\nsecond\t\r\n"));
    }

    public function testTextPreservesAMeaningfulTrailingBlankLine(): void
    {
        self::assertSame("first\n", (new TextNormalizer())->normalize("first\n\n"));
    }
}

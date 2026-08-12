<?php

declare(strict_types=1);

namespace PhpReplay\Normalize;

final readonly class HtmlNormalizer implements NormalizerInterface
{
    public function normalize(mixed $value): string
    {
        $html = str_replace(["\r\n", "\r"], "\n", (string) ($value ?? ''));
        $html = preg_replace('/>\s+</u', '><', $html) ?? $html;

        return trim($html);
    }
}

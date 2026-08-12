<?php

declare(strict_types=1);

namespace PhpReplay\Normalize;

final readonly class TextNormalizer implements NormalizerInterface
{
    public function normalize(mixed $value): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", (string) ($value ?? ''));
        $text = preg_replace('/[ \t]+$/m', '', $text) ?? $text;

        return str_ends_with($text, "\n") ? substr($text, 0, -1) : $text;
    }
}

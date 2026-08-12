<?php

declare(strict_types=1);

namespace PhpReplay\Normalize;

interface NormalizerInterface
{
    public function normalize(mixed $value): mixed;
}

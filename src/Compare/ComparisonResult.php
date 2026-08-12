<?php

declare(strict_types=1);

namespace PhpReplay\Compare;

use InvalidArgumentException;

final readonly class ComparisonResult
{
    /**
     * @param list<Difference> $differences
     */
    public function __construct(public array $differences = [])
    {
        foreach ($differences as $difference) {
            if (!$difference instanceof Difference) {
                throw new InvalidArgumentException('Every comparison difference must be a Difference instance.');
            }
        }
    }

    public function passed(): bool
    {
        return $this->differences === [];
    }

    public function isMatch(): bool
    {
        return $this->passed();
    }

    /**
     * @return list<Difference>
     */
    public function differences(): array
    {
        return $this->differences;
    }
}

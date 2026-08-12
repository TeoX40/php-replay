<?php

declare(strict_types=1);

namespace PhpReplay\Replay;

use PhpReplay\Compare\ComparisonResult;
use PhpReplay\Http\RecordedResponse;
use PhpReplay\Recording\Recording;

final readonly class ReplayResult
{
    public function __construct(
        public Recording $recording,
        public RecordedResponse $actualResponse,
        public ComparisonResult $comparison,
    ) {
    }

    public function passed(): bool
    {
        return $this->comparison->passed();
    }
}

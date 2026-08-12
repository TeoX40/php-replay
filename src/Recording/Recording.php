<?php

declare(strict_types=1);

namespace PhpReplay\Recording;

use DateTimeImmutable;
use InvalidArgumentException;
use PhpReplay\Http\RecordedRequest;
use PhpReplay\Http\RecordedResponse;

final readonly class Recording
{
    public function __construct(
        public string $name,
        public RecordedRequest $request,
        public RecordedResponse $response,
        public ?DateTimeImmutable $recordedAt = null,
    ) {
        if ($name === '' || preg_match('/[\x00-\x1f\x7f]/', $name) === 1) {
            throw new InvalidArgumentException('The recording name must be non-empty and contain no control characters.');
        }
    }
}

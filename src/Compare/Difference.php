<?php

declare(strict_types=1);

namespace PhpReplay\Compare;

final readonly class Difference
{
    public const STATUS_CHANGED = 'status_changed';
    public const HEADER_MISSING = 'header_missing';
    public const HEADER_CHANGED = 'header_changed';
    public const HEADER_ADDED = 'header_added';
    public const JSON_VALUE_CHANGED = 'json_value_changed';
    public const JSON_VALUE_MISSING = 'json_value_missing';
    public const JSON_VALUE_ADDED = 'json_value_added';
    public const BODY_CHANGED = 'body_changed';

    public function __construct(
        public string $path,
        public mixed $expected,
        public mixed $actual,
        public string $type,
    ) {
    }
}

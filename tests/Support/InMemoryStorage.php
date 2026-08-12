<?php

declare(strict_types=1);

namespace PhpReplay\Tests\Support;

use PhpReplay\Recording\Recording;
use PhpReplay\Storage\StorageInterface;

final class InMemoryStorage implements StorageInterface
{
    /** @var list<Recording> */
    public array $recordings = [];

    public function save(Recording $recording): void
    {
        $this->recordings[] = $recording;
    }

    public function all(): iterable
    {
        return $this->recordings;
    }
}

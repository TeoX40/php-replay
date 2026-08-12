<?php

declare(strict_types=1);

namespace PhpReplay\Storage;

use PhpReplay\Recording\Recording;

interface StorageInterface
{
    public function save(Recording $recording): void;

    /** @return iterable<Recording> */
    public function all(): iterable;
}

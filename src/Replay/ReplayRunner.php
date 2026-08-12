<?php

declare(strict_types=1);

namespace PhpReplay\Replay;

use PhpReplay\Storage\StorageInterface;

final class ReplayRunner
{
    private int $skippedCount = 0;

    /** @param list<string>|null $allowedMethods null permits every recorded method */
    public function __construct(
        private readonly StorageInterface $storage,
        private readonly Replayer $replayer,
        private readonly ?array $allowedMethods = ['GET', 'HEAD'],
    ) {
    }

    /** @return list<ReplayResult> */
    public function run(): array
    {
        $this->skippedCount = 0;
        $results = [];
        foreach ($this->storage->all() as $recording) {
            if ($this->allowedMethods !== null && !in_array($recording->request->method, $this->allowedMethods, true)) {
                ++$this->skippedCount;
                continue;
            }

            $results[] = $this->replayer->replay($recording);
        }

        return $results;
    }

    public function skippedCount(): int
    {
        return $this->skippedCount;
    }
}

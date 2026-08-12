<?php

declare(strict_types=1);

namespace PhpReplay\Replay;

use PhpReplay\Storage\StorageInterface;

final readonly class ReplayRunner
{
    /** @param list<string>|null $allowedMethods null permits every recorded method */
    public function __construct(
        private StorageInterface $storage,
        private Replayer $replayer,
        private ?array $allowedMethods = ['GET', 'HEAD'],
    )
    {
    }

    /** @return list<ReplayResult> */
    public function run(): array
    {
        $results = [];
        foreach ($this->storage->all() as $recording) {
            if ($this->allowedMethods !== null && !in_array($recording->request->method, $this->allowedMethods, true)) {
                continue;
            }

            $results[] = $this->replayer->replay($recording);
        }

        return $results;
    }
}

<?php

declare(strict_types=1);

namespace PhpReplay\Replay;

use PhpReplay\Compare\Comparator;
use PhpReplay\Http\ReplayHttpClientInterface;
use PhpReplay\Recording\Recording;
use PhpReplay\Security\Redactor;

final readonly class Replayer
{
    public function __construct(
        private ReplayHttpClientInterface $httpClient,
        private Comparator $comparator,
        private Redactor $redactor = new Redactor(),
    ) {
    }

    public function replay(Recording $recording): ReplayResult
    {
        $actual = $this->redactor->redactResponse($this->httpClient->send($recording->request));

        return new ReplayResult($recording, $actual, $this->comparator->compare($recording->response, $actual));
    }
}

<?php

declare(strict_types=1);

namespace PhpReplay\Http;

interface ReplayHttpClientInterface
{
    public function send(RecordedRequest $request): RecordedResponse;
}

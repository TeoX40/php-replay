<?php

declare(strict_types=1);

namespace PhpReplay\Recording;

use DateTimeImmutable;
use PhpReplay\Http\RecordedRequest;
use PhpReplay\Http\RecordedResponse;
use PhpReplay\Security\Redactor;
use PhpReplay\Storage\StorageInterface;

final readonly class Recorder
{
    public function __construct(
        private StorageInterface $storage,
        private Redactor $redactor = new Redactor(),
    ) {
    }

    public function record(
        RecordedRequest $request,
        RecordedResponse $response,
        ?string $name = null,
    ): Recording {
        $recording = new Recording(
            $name ?? $this->defaultName($request),
            $this->redactor->redactRequest($request),
            $this->redactor->redactResponse($response),
            new DateTimeImmutable(),
        );

        $this->storage->save($recording);

        return $recording;
    }

    private function defaultName(RecordedRequest $request): string
    {
        $path = parse_url($request->uri, PHP_URL_PATH);
        $path = is_string($path) ? trim($path, '/') : '';

        return strtolower($request->method) . ($path === '' ? '-home' : '-' . str_replace('/', '-', $path));
    }
}

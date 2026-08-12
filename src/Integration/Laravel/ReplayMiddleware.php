<?php

declare(strict_types=1);

namespace PhpReplay\Integration\Laravel;

use Closure;
use Illuminate\Http\Request;
use PhpReplay\Integration\HttpFoundationConverter;
use PhpReplay\Recording\Recorder;
use Symfony\Component\HttpFoundation\Response;

final readonly class ReplayMiddleware
{
    private bool $enabled;

    public function __construct(
        private Recorder $recorder,
        private HttpFoundationConverter $converter = new HttpFoundationConverter(),
        ?bool $enabled = null,
    ) {
        $this->enabled = $enabled ?? getenv('PHP_REPLAY_RECORD') === '1';
    }

    public function handle(Request $request, Closure $next): mixed
    {
        $response = $next($request);

        if (!$this->enabled || !$response instanceof Response) {
            return $response;
        }

        $recordedResponse = $this->converter->response($response);
        if ($recordedResponse !== null) {
            $this->recorder->record($this->converter->request($request), $recordedResponse);
        }

        return $response;
    }
}

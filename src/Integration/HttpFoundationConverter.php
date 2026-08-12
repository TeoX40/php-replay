<?php

declare(strict_types=1);

namespace PhpReplay\Integration;

use JsonException;
use PhpReplay\Http\RecordedRequest;
use PhpReplay\Http\RecordedResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/** Converts Symfony HttpFoundation messages, also used by Laravel. */
final class HttpFoundationConverter
{
    public function request(Request $request): RecordedRequest
    {
        return new RecordedRequest(
            strtoupper($request->getMethod()),
            $request->getPathInfo(),
            $request->query->all(),
            $request->headers->all(),
            $this->requestBody($request),
        );
    }

    public function response(Response $response): ?RecordedResponse
    {
        $content = $response->getContent();
        if ($content === false) {
            return null;
        }

        return new RecordedResponse(
            $response->getStatusCode(),
            $response->headers->all(),
            $this->decodeJson($content, (string) $response->headers->get('content-type')),
        );
    }

    private function requestBody(Request $request): mixed
    {
        $form = $request->request->all();
        if ($form !== []) {
            return $form;
        }

        $content = $request->getContent();
        if ($content !== '') {
            return $this->decodeJson($content, (string) $request->headers->get('content-type'));
        }

        return null;
    }

    private function decodeJson(string $content, string $contentType): mixed
    {
        if (!$this->isJson($contentType) || $content === '') {
            return $content;
        }

        try {
            return json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return $content;
        }
    }

    private function isJson(string $contentType): bool
    {
        return preg_match('~(?:application|text)/(?:[^;]+\+)?json(?:;|$)~i', $contentType) === 1;
    }
}

<?php

declare(strict_types=1);

namespace PhpReplay\Compare;

use InvalidArgumentException;
use PhpReplay\Http\RecordedResponse;
use PhpReplay\Normalize\HeaderNormalizer;
use PhpReplay\Normalize\HtmlNormalizer;
use PhpReplay\Normalize\JsonNormalizer;
use PhpReplay\Normalize\TextNormalizer;
use PhpReplay\Security\Redactor;

final readonly class Comparator
{
    public function __construct(
        private JsonNormalizer $jsonNormalizer = new JsonNormalizer(),
        private HtmlNormalizer $htmlNormalizer = new HtmlNormalizer(),
        private TextNormalizer $textNormalizer = new TextNormalizer(),
        private HeaderNormalizer $headerNormalizer = new HeaderNormalizer(),
        private bool $strictHeaders = false,
    ) {
    }

    public function compare(RecordedResponse $expected, RecordedResponse $actual): ComparisonResult
    {
        $differences = [];

        if ($expected->status !== $actual->status) {
            $differences[] = new Difference('status', $expected->status, $actual->status, Difference::STATUS_CHANGED);
        }

        $expectedHeaders = $this->headerNormalizer->normalize($expected->headers);
        $actualHeaders = $this->headerNormalizer->normalize($actual->headers);
        $this->compareHeaders($expectedHeaders, $actualHeaders, $differences);

        $expectedContentType = $this->contentType($expected->headers);
        $actualContentType = $this->contentType($actual->headers);
        $expectedIsJson = $this->isJson($expectedContentType, $expected->body);
        $actualIsJson = $this->isJson($actualContentType, $actual->body);
        $expectedBody = $this->normalizeBody($expected->body, $expectedContentType);
        $actualBody = $this->normalizeBody($actual->body, $actualContentType);

        if ($expectedIsJson || $actualIsJson) {
            $this->compareJson($expectedBody, $actualBody, '', $differences);
        } else {
            if ($expectedBody !== Redactor::REDACTED && $expectedBody !== $actualBody) {
                $differences[] = new Difference('body', $expectedBody, $actualBody, Difference::BODY_CHANGED);
            }
        }

        return new ComparisonResult($differences);
    }

    /**
     * @param array<string, string|list<string>> $expected
     * @param array<string, string|list<string>> $actual
     * @param list<Difference> $differences
     */
    private function compareHeaders(array $expected, array $actual, array &$differences): void
    {
        foreach ($expected as $name => $expectedValue) {
            if ($expectedValue === Redactor::REDACTED) {
                continue;
            }

            if (!array_key_exists($name, $actual)) {
                $differences[] = new Difference('headers.'.$name, $expectedValue, null, Difference::HEADER_MISSING);
            } elseif ($expectedValue !== $actual[$name]) {
                $differences[] = new Difference('headers.'.$name, $expectedValue, $actual[$name], Difference::HEADER_CHANGED);
            }
        }

        if (!$this->strictHeaders) {
            return;
        }

        foreach (array_diff_key($actual, $expected) as $name => $actualValue) {
            $differences[] = new Difference('headers.'.$name, null, $actualValue, Difference::HEADER_ADDED);
        }
    }

    /**
     * @param list<Difference> $differences
     */
    private function compareJson(mixed $expected, mixed $actual, string $path, array &$differences): void
    {
        if ($expected === Redactor::REDACTED) {
            return;
        }

        if (!is_array($expected) || !is_array($actual)) {
            if ($expected !== $actual) {
                $differences[] = new Difference($path === '' ? 'body' : $path, $expected, $actual, Difference::JSON_VALUE_CHANGED);
            }

            return;
        }

        foreach ($expected as $key => $expectedValue) {
            $childPath = $this->appendJsonPath($path, $key, array_is_list($expected));
            if ($expectedValue === Redactor::REDACTED) {
                continue;
            }

            if (!array_key_exists($key, $actual)) {
                $differences[] = new Difference($childPath, $expectedValue, null, Difference::JSON_VALUE_MISSING);
                continue;
            }

            $this->compareJson($expectedValue, $actual[$key], $childPath, $differences);
        }

        foreach ($actual as $key => $actualValue) {
            if (!array_key_exists($key, $expected)) {
                $differences[] = new Difference(
                    $this->appendJsonPath($path, $key, array_is_list($actual)),
                    null,
                    $actualValue,
                    Difference::JSON_VALUE_ADDED,
                );
            }
        }
    }

    private function appendJsonPath(string $path, int|string $key, bool $parentIsList): string
    {
        if ($parentIsList) {
            return $path.'['.$key.']';
        }

        return $path === '' ? (string) $key : $path.'.'.$key;
    }

    /**
     * @param array<string, string|list<string>> $headers
     */
    private function contentType(array $headers): ?string
    {
        foreach ($headers as $name => $value) {
            if (strtolower($name) !== 'content-type') {
                continue;
            }

            return is_array($value) ? ($value[0] ?? null) : $value;
        }

        return null;
    }

    private function isJson(?string $contentType, mixed $body): bool
    {
        return is_array($body)
            || ($contentType !== null && preg_match('~(?:application|text)/(?:[^;]+\+)?json(?:;|$)~i', $contentType) === 1);
    }

    private function isHtml(?string $contentType): bool
    {
        return $contentType !== null && preg_match('~(?:text/html|application/xhtml\+xml)(?:;|$)~i', $contentType) === 1;
    }

    private function normalizeBody(mixed $body, ?string $contentType): mixed
    {
        if ($this->isJson($contentType, $body)) {
            try {
                return $this->jsonNormalizer->normalize($body);
            } catch (InvalidArgumentException) {
                return $this->textNormalizer->normalize($body);
            }
        }

        return $this->isHtml($contentType)
            ? $this->htmlNormalizer->normalize($body)
            : $this->textNormalizer->normalize($body);
    }
}

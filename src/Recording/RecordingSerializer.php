<?php

declare(strict_types=1);

namespace PhpReplay\Recording;

use DateTimeImmutable;
use InvalidArgumentException;
use JsonException;
use PhpReplay\Http\RecordedRequest;
use PhpReplay\Http\RecordedResponse;
use UnexpectedValueException;

final class RecordingSerializer
{
    private const VERSION = 1;

    /** @return array<string, mixed> */
    public function serialize(Recording $recording): array
    {
        return [
            'version' => self::VERSION,
            'name' => $recording->name,
            'recorded_at' => $recording->recordedAt?->format(DATE_ATOM),
            'request' => [
                'method' => $recording->request->method,
                'uri' => $recording->request->uri,
                'query' => $recording->request->query,
                'headers' => $recording->request->headers,
                'body' => $recording->request->body,
            ],
            'response' => [
                'status' => $recording->response->status,
                'headers' => $recording->response->headers,
                'body' => $recording->response->body,
            ],
        ];
    }

    /** @param array<string, mixed> $data */
    public function deserialize(array $data): Recording
    {
        if (($data['version'] ?? null) !== self::VERSION) {
            throw new UnexpectedValueException('Unsupported or missing recording version.');
        }

        $name = $this->requiredString($data, 'name');
        $request = $this->requiredArray($data, 'request');
        $response = $this->requiredArray($data, 'response');

        $recordedAt = null;
        if (array_key_exists('recorded_at', $data) && $data['recorded_at'] !== null) {
            if (!is_string($data['recorded_at']) || $data['recorded_at'] === '') {
                throw new UnexpectedValueException('Recording field "recorded_at" must be a date string or null.');
            }

            try {
                $recordedAt = new DateTimeImmutable($data['recorded_at']);
            } catch (\Exception $exception) {
                throw new UnexpectedValueException('Recording field "recorded_at" is not a valid date.', 0, $exception);
            }
        }

        try {
        try {
            return new Recording(
                $name,
                new RecordedRequest(
                    $this->requiredString($request, 'method', 'request'),
                    $this->requiredString($request, 'uri', 'request'),
                    $this->optionalArray($request, 'query', 'request'),
                    $this->optionalArray($request, 'headers', 'request'),
                    $request['body'] ?? null,
                ),
                new RecordedResponse(
                    $this->requiredInt($response, 'status', 'response'),
                    $this->optionalArray($response, 'headers', 'response'),
                    $response['body'] ?? null,
                ),
                $recordedAt,
            );
        } catch (InvalidArgumentException $exception) {
            throw new UnexpectedValueException('Invalid recording data: '.$exception->getMessage(), 0, $exception);
        }
        } catch (InvalidArgumentException $exception) {
            throw new UnexpectedValueException('The recording contains invalid HTTP data: ' . $exception->getMessage(), 0, $exception);
        }
    }

    public function encode(Recording $recording): string
    {
        try {
            return json_encode(
                $this->serialize($recording),
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
            ) . "\n";
        } catch (JsonException $exception) {
            throw new UnexpectedValueException('The recording contains a value that cannot be encoded as JSON.', 0, $exception);
        }
    }

    public function decode(string $json): Recording
    {
        try {
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new UnexpectedValueException('The recording file does not contain valid JSON.', 0, $exception);
        }

        if (!is_array($data) || array_is_list($data)) {
            throw new UnexpectedValueException('The recording JSON root must be an object.');
        }

        return $this->deserialize($data);
    }

    /** @param array<string, mixed> $data */
    private function requiredString(array $data, string $key, string $scope = 'recording'): string
    {
        if (!array_key_exists($key, $data) || !is_string($data[$key]) || $data[$key] === '') {
            throw new UnexpectedValueException(sprintf('%s field "%s" must be a non-empty string.', ucfirst($scope), $key));
        }

        return $data[$key];
    }

    /** @param array<string, mixed> $data
     *  @return array<string, mixed>
     */
    private function requiredArray(array $data, string $key): array
    {
        if (!array_key_exists($key, $data) || !is_array($data[$key]) || array_is_list($data[$key])) {
            throw new UnexpectedValueException(sprintf('Recording field "%s" must be an object.', $key));
        }

        return $data[$key];
    }

    /** @param array<string, mixed> $data
     *  @return array<mixed>
     */
    private function optionalArray(array $data, string $key, string $scope): array
    {
        if (!array_key_exists($key, $data)) {
            return [];
        }

        if (!is_array($data[$key])) {
            throw new UnexpectedValueException(sprintf('%s field "%s" must be an object.', ucfirst($scope), $key));
        }

        return $data[$key];
    }

    /** @param array<string, mixed> $data */
    private function requiredInt(array $data, string $key, string $scope): int
    {
        if (!array_key_exists($key, $data) || !is_int($data[$key])) {
            throw new UnexpectedValueException(sprintf('%s field "%s" must be an integer.', ucfirst($scope), $key));
        }

        return $data[$key];
    }
}

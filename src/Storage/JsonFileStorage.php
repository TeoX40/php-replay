<?php

declare(strict_types=1);

namespace PhpReplay\Storage;

use PhpReplay\Recording\Recording;
use PhpReplay\Recording\RecordingSerializer;
use RuntimeException;
use UnexpectedValueException;

final class JsonFileStorage implements StorageInterface
{
    private readonly string $directory;

    public function __construct(
        string $directory,
        private readonly RecordingSerializer $serializer = new RecordingSerializer(),
    ) {
        if ($directory === '' || str_contains($directory, "\0")) {
            throw new \InvalidArgumentException('The storage directory must be a non-empty valid path.');
        }

        $this->directory = rtrim($directory, DIRECTORY_SEPARATOR);
    }

    public function save(Recording $recording): void
    {
        $this->ensureDirectory();

        $slug = $this->slug($recording->name);
        for ($attempt = 0; $attempt < 1000; ++$attempt) {
            $sequence = $this->nextSequence();
            $path = $this->directory . DIRECTORY_SEPARATOR . sprintf('%03d-%s.json', $sequence, $slug);
            $handle = @fopen($path, 'x');
            if ($handle === false) {
                continue;
            }

            try {
                if (!chmod($path, 0600)) {
                    throw new RuntimeException(sprintf('Could not secure recording file "%s".', $path));
                }

                $json = $this->serializer->encode($recording);
                if (fwrite($handle, $json) !== strlen($json)) {
                    throw new RuntimeException(sprintf('Could not write complete recording file "%s".', $path));
                }

                if (!fflush($handle)) {
                    throw new RuntimeException(sprintf('Could not flush recording file "%s".', $path));
                }
            } catch (\Throwable $exception) {
                fclose($handle);
                @unlink($path);
                throw $exception;
            }

            fclose($handle);

            return;
        }

        throw new RuntimeException('Could not allocate a unique recording filename.');
    }

    public function all(): iterable
    {
        if (!is_dir($this->directory)) {
            return;
        }

        $files = glob($this->directory . DIRECTORY_SEPARATOR . '*.json');
        if ($files === false) {
            throw new RuntimeException(sprintf('Could not list recording directory "%s".', $this->directory));
        }

        sort($files, SORT_STRING);
        foreach ($files as $path) {
            if (!is_file($path) || is_link($path)) {
                continue;
            }

            $json = file_get_contents($path);
            if ($json === false) {
                throw new RuntimeException(sprintf('Could not read recording file "%s".', $path));
            }

            try {
                yield $this->serializer->decode($json);
            } catch (UnexpectedValueException $exception) {
                throw new UnexpectedValueException(sprintf('Invalid recording file "%s": %s', basename($path), $exception->getMessage()), 0, $exception);
            }
        }
    }

    private function ensureDirectory(): void
    {
        if (is_link($this->directory)) {
            throw new RuntimeException('The recording directory must not be a symbolic link.');
        }

        if (is_dir($this->directory)) {
            return;
        }

        if (file_exists($this->directory) || (!@mkdir($this->directory, 0700, true) && !is_dir($this->directory))) {
            throw new RuntimeException(sprintf('Could not create recording directory "%s".', $this->directory));
        }

        if (!chmod($this->directory, 0700)) {
            throw new RuntimeException(sprintf('Could not secure recording directory "%s".', $this->directory));
        }
    }

    private function nextSequence(): int
    {
        $files = glob($this->directory . DIRECTORY_SEPARATOR . '*.json') ?: [];
        $maximum = 0;
        foreach ($files as $path) {
            if (preg_match('/^(\d+)-/', basename($path), $matches) === 1) {
                $maximum = max($maximum, (int) $matches[1]);
            }
        }

        return $maximum + 1;
    }

    private function slug(string $name): string
    {
        $slug = strtolower($name);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
        $slug = trim($slug, '-');

        return $slug !== '' ? substr($slug, 0, 80) : 'recording';
    }
}

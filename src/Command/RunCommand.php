<?php

declare(strict_types=1);

namespace PhpReplay\Command;

use PhpReplay\Compare\Comparator;
use PhpReplay\Compare\Difference;
use PhpReplay\Config\ConfigLoader;
use PhpReplay\Http\HttpClient;
use PhpReplay\Normalize\HeaderNormalizer;
use PhpReplay\Normalize\HtmlNormalizer;
use PhpReplay\Normalize\JsonNormalizer;
use PhpReplay\Normalize\TextNormalizer;
use PhpReplay\Replay\Replayer;
use PhpReplay\Replay\ReplayRunner;
use PhpReplay\Storage\JsonFileStorage;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Throwable;

#[AsCommand(name: 'run', description: 'Replay all recorded HTTP interactions.')]
final class RunCommand extends Command
{
    public function __construct(
        private readonly ?ReplayRunner $runner = null,
        private readonly ?ConfigLoader $configLoader = null,
        private readonly ?string $workingDirectory = null,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('config', 'c', InputOption::VALUE_REQUIRED, 'Path to php-replay.php.');
        $this->addOption('allow-unsafe', null, InputOption::VALUE_NONE, 'Replay state-changing methods such as POST, PUT, PATCH, and DELETE.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        try {
            $runner = $this->runner ?? $this->createRunner(
                is_string($input->getOption('config')) ? $input->getOption('config') : null,
                (bool) $input->getOption('allow-unsafe'),
            );
            $results = $runner->run();
        } catch (Throwable $exception) {
            $io->error($exception->getMessage());

            return 2;
        }

        if ($results === []) {
            $io->warning('No recordings found.');

            return Command::SUCCESS;
        }

        $failed = 0;
        foreach ($results as $result) {
            if ($result->passed()) {
                $io->writeln(sprintf('<info>PASS</info> %s', $result->recording->name));
                continue;
            }

            ++$failed;
            $io->writeln(sprintf('<error>FAIL</error> %s', $result->recording->name));
            foreach ($result->comparison->differences as $difference) {
                $io->writeln($this->formatDifference($difference));
            }
        }

        $io->newLine();
        $io->writeln(sprintf('%d passed, %d failed.', count($results) - $failed, $failed));

        return $failed === 0 ? Command::SUCCESS : Command::FAILURE;
    }

    private function createRunner(?string $configPath, bool $allowUnsafe): ReplayRunner
    {
        $cwd = $this->workingDirectory ?? getcwd();
        if ($cwd === false) {
            throw new \RuntimeException('Cannot determine the working directory.');
        }

        if ($configPath !== null && !$this->isAbsolutePath($configPath)) {
            $configPath = $cwd . DIRECTORY_SEPARATOR . $configPath;
        }

        $config = ($this->configLoader ?? new ConfigLoader())->load($configPath ?? $cwd . DIRECTORY_SEPARATOR . 'php-replay.php');
        $storagePath = $this->isAbsolutePath($config->storage) ? $config->storage : $cwd . DIRECTORY_SEPARATOR . $config->storage;
        $comparator = new Comparator(
            new JsonNormalizer($config->ignoreJson),
            new HtmlNormalizer(),
            new TextNormalizer(),
            new HeaderNormalizer($config->ignoreHeaders),
        );

        return new ReplayRunner(
            new JsonFileStorage($storagePath),
            new Replayer(new HttpClient($config->baseUrl), $comparator),
            $allowUnsafe ? null : $config->methods,
        );
    }

    private function formatDifference(Difference $difference): string
    {
        return sprintf(
            '  - %s (%s): expected %s, got %s',
            $difference->path,
            $difference->type,
            $this->displayValue($difference->expected),
            $this->displayValue($difference->actual),
        );
    }

    private function displayValue(mixed $value): string
    {
        $encoded = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return $encoded === false ? get_debug_type($value) : $encoded;
    }

    private function isAbsolutePath(string $path): bool
    {
        return str_starts_with($path, '/') || preg_match('~^[A-Za-z]:[\\\\/]~', $path) === 1;
    }
}

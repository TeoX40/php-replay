<?php

declare(strict_types=1);

namespace PhpReplay\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'record', description: 'Show how to enable request recording in your application.')]
final class RecordCommand extends Command
{
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Record application traffic');
        $io->writeln('Start your application with recording enabled, then exercise the requests you want to preserve:');
        $io->newLine();
        $io->writeln('  <info>PHP_REPLAY_RECORD=1 php -S 127.0.0.1:8000 -t public</info>');
        $io->newLine();
        $io->note('Your application integration must check PHP_REPLAY_RECORD and pass normalized request/response pairs to php-replay. The MVP does not run an HTTP proxy.');

        return Command::SUCCESS;
    }
}

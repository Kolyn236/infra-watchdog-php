<?php

declare(strict_types=1);

namespace InfraWatchdog\Bridge\Symfony\Command;

use InfraWatchdog\Domain\Result\CheckCollectionResult;
use InfraWatchdog\Domain\Result\CheckResult;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

final class HealthCheckCommand extends Command
{
    protected static string $defaultName = 'infra-watchdog:check';

    protected static string $defaultDescription = 'Run infrastructure health checks using InfraWatchdog.';

    /** @var callable(): CheckCollectionResult */
    private $runner;

    /** @var callable(CheckCollectionResult): bool */
    private $hasFailures;

    /**
     * @param callable(): CheckCollectionResult $runner
     * @param callable(CheckCollectionResult): bool $hasFailures
     */
    public function __construct(
        callable $runner,
        callable $hasFailures,
    ) {
        $this->runner = $runner;
        $this->hasFailures = $hasFailures;
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $collection = ($this->runner)();

        if (($this->hasFailures)($collection)) {
            $output->writeln('<error>Infrastructure checks failed.</error>');

            foreach ($collection->results as $result) {
                if ($result->isFailed()) {
                    $output->writeln(sprintf(
                        '- [%s] %s: %s',
                        $result->status->name,
                        $result->name,
                        $result->message,
                    ));
                }
            }

            return Command::FAILURE;
        }

        $output->writeln('<info>All infrastructure checks passed.</info>');

        return Command::SUCCESS;
    }
}


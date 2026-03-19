<?php

declare(strict_types=1);

namespace InfraWatchdog\Bridge\Laravel\Command;

use InfraWatchdog\Domain\Result\CheckCollectionResult;
use Illuminate\Console\Command;

final class HealthCheckCommand extends Command
{
    protected $signature = 'infra-watchdog:check';

    protected $description = 'Run infrastructure health checks using InfraWatchdog.';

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
        parent::__construct();
        $this->runner = $runner;
        $this->hasFailures = $hasFailures;
    }

    public function handle(): int
    {
        $collection = ($this->runner)();

        if (($this->hasFailures)($collection)) {
            $this->components->error('Infrastructure checks failed.');

            $failedChecks = [];
            foreach ($collection->results as $result) {
                if ($result->isFailed()) {
                    $failedChecks[] = [
                        'Status' => $result->status->name,
                        'Check' => $result->name,
                        'Message' => $result->message,
                    ];
                }
            }

            if ($failedChecks) {
                $this->table(
                    ['Status', 'Check', 'Message'],
                    $failedChecks,
                );
            }

            return self::FAILURE;
        }

        $this->components->info('All infrastructure checks passed.');

        return self::SUCCESS;
    }
}

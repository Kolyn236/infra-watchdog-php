<?php

declare(strict_types=1);

namespace InfraWatchdog\Application\Runner;

use InfraWatchdog\Domain\Check\CheckInterface;
use InfraWatchdog\Domain\Check\FailureReporterInterface;
use InfraWatchdog\Domain\Result\CheckCollectionResult;
use InfraWatchdog\Domain\Result\CheckResult;

final readonly class CheckRunner
{
    /**
     * @param iterable<CheckInterface> $checks
     */
    public function __construct(
        private iterable $checks,
        private ?FailureReporterInterface $reporter = null,
    ) {
    }

    public function run(): CheckCollectionResult
    {
        $results = [];

        foreach ($this->checks as $check) {
            try {
                $result = $check->check();
            } catch (\Throwable $exception) {
                $result = CheckResult::failed(
                    name: $check->name(),
                    message: sprintf('Unhandled exception: %s', $exception->getMessage()),
                    durationMs: 0.0,
                    context: [
                        'exception_class' => $exception::class,
                    ],
                );
            }

            $results[] = $result;

            if ($result->isFailed() && $this->reporter !== null) {
                $this->reporter->report($result);
            }
        }

        return new CheckCollectionResult($results);
    }

    public function hasFailures(CheckCollectionResult $results): bool
    {
        return !$results->isSuccessful();
    }
}

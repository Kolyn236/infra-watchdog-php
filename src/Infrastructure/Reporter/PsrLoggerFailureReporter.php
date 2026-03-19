<?php

declare(strict_types=1);

namespace InfraWatchdog\Infrastructure\Reporter;

use InfraWatchdog\Domain\Check\FailureReporterInterface;
use InfraWatchdog\Domain\Result\CheckResult;
use Psr\Log\LoggerInterface;

final readonly class PsrLoggerFailureReporter implements FailureReporterInterface
{
    public function __construct(
        private LoggerInterface $logger,
    ) {
    }

    public function report(CheckResult $result): void
    {
        $this->logger->error(
            sprintf('[infra-watchdog] Check "%s" failed: %s', $result->name, $result->message),
            [
                'status' => $result->status->value,
                'duration_ms' => $result->durationMs,
                'context' => $result->context,
            ],
        );
    }
}

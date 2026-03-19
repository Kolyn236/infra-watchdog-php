<?php

declare(strict_types=1);

namespace InfraWatchdog\Infrastructure\Reporter;

use InfraWatchdog\Domain\Check\FailureReporterInterface;
use InfraWatchdog\Domain\Result\CheckResult;

final class NullFailureReporter implements FailureReporterInterface
{
    public function report(CheckResult $result): void
    {
    }
}

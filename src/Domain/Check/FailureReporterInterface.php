<?php

declare(strict_types=1);

namespace InfraWatchdog\Domain\Check;

use InfraWatchdog\Domain\Result\CheckResult;

interface FailureReporterInterface
{
    public function report(CheckResult $result): void;
}

<?php

declare(strict_types=1);

namespace InfraWatchdog\Domain\Check;

use InfraWatchdog\Domain\Result\CheckResult;

interface CheckInterface
{
    public function name(): string;

    public function check(): CheckResult;
}

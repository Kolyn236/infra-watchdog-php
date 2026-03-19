<?php

declare(strict_types=1);

namespace InfraWatchdog\Tests\Bridge\Laravel\Command;

use InfraWatchdog\Bridge\Laravel\Command\HealthCheckCommand;
use InfraWatchdog\Domain\Result\CheckCollectionResult;
use InfraWatchdog\Domain\Result\CheckResult;
use InfraWatchdog\Domain\Result\CheckStatus;
use PHPUnit\Framework\TestCase;

final class HealthCheckCommandTest extends TestCase
{
    public function testCommandSucceedsWhenAllChecksPass(): void
    {
        $results = new CheckCollectionResult([
            CheckResult::ok('db', 'Database is ok.', 1.0),
        ]);

        $command = new HealthCheckCommand(
            runner: fn (): CheckCollectionResult => $results,
            hasFailures: fn (CheckCollectionResult $collection): bool => false,
        );

        $exitCode = $command->handle();

        self::assertSame(0, $exitCode);
    }

    public function testCommandFailsWhenThereAreFailedChecks(): void
    {
        $results = new CheckCollectionResult([
            CheckResult::failed('db', 'Database is down.', 2.0),
            new CheckResult('cache', CheckStatus::Failed, 'Redis is down.', 3.0),
        ]);

        $command = new HealthCheckCommand(
            runner: fn (): CheckCollectionResult => $results,
            hasFailures: fn (CheckCollectionResult $collection): bool => true,
        );

        $exitCode = $command->handle();

        self::assertSame(1, $exitCode);
    }
}

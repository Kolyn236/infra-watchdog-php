<?php

declare(strict_types=1);

namespace InfraWatchdog\Tests\Bridge\Symfony\Command;

use InfraWatchdog\Bridge\Symfony\Command\HealthCheckCommand;
use InfraWatchdog\Domain\Result\CheckCollectionResult;
use InfraWatchdog\Domain\Result\CheckResult;
use InfraWatchdog\Domain\Result\CheckStatus;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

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
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([]);

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('All infrastructure checks passed.', $tester->getDisplay());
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
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([]);
        $output = $tester->getDisplay();

        self::assertSame(1, $exitCode);
        self::assertStringContainsString('Infrastructure checks failed.', $output);
        self::assertStringContainsString('db', $output);
        self::assertStringContainsString('cache', $output);
    }
}


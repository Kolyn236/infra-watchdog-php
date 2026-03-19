<?php

declare(strict_types=1);

namespace InfraWatchdog\Tests\Unit;

use InfraWatchdog\Application\Runner\CheckRunner;
use InfraWatchdog\Domain\Check\CheckInterface;
use InfraWatchdog\Domain\Check\FailureReporterInterface;
use InfraWatchdog\Domain\Result\CheckResult;
use PHPUnit\Framework\TestCase;

final class CheckRunnerTest extends TestCase
{
    public function testRunnerReturnsSuccessfulCollectionWhenAllChecksPass(): void
    {
        $runner = new CheckRunner([
            new SuccessfulCheck('postgres'),
            new SuccessfulCheck('http'),
        ]);

        $results = $runner->run();

        self::assertTrue($results->isSuccessful());
        self::assertSame(2, $results->count());
        self::assertSame(0, $results->failedCount());
    }

    public function testRunnerReportsFailedChecks(): void
    {
        $reporter = new InMemoryFailureReporter();
        $runner = new CheckRunner([
            new FailingCheck('redis'),
        ], $reporter);

        $results = $runner->run();

        self::assertTrue($runner->hasFailures($results));
        self::assertCount(1, $reporter->reported);
        self::assertSame('redis', $reporter->reported[0]->name);
    }

    public function testRunnerConvertsUnhandledExceptionToFailedResult(): void
    {
        $runner = new CheckRunner([
            new ExplodingCheck('rabbitmq'),
        ]);

        $results = $runner->run();

        self::assertSame(1, $results->failedCount());
        self::assertSame('rabbitmq', $results->results[0]->name);
        self::assertStringContainsString('Unhandled exception', $results->results[0]->message);
    }
}

final readonly class SuccessfulCheck implements CheckInterface
{
    public function __construct(private string $name)
    {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function check(): CheckResult
    {
        return CheckResult::ok($this->name, 'ok', 1.0);
    }
}

final readonly class FailingCheck implements CheckInterface
{
    public function __construct(private string $name)
    {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function check(): CheckResult
    {
        return CheckResult::failed($this->name, 'failed', 1.0);
    }
}

final readonly class ExplodingCheck implements CheckInterface
{
    public function __construct(private string $name)
    {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function check(): CheckResult
    {
        throw new \RuntimeException('boom');
    }
}

final class InMemoryFailureReporter implements FailureReporterInterface
{
    /** @var list<CheckResult> */
    public array $reported = [];

    public function report(CheckResult $result): void
    {
        $this->reported[] = $result;
    }
}

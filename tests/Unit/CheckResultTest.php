<?php

declare(strict_types=1);

namespace InfraWatchdog\Tests\Unit;

use InfraWatchdog\Domain\Result\CheckResult;
use PHPUnit\Framework\TestCase;

final class CheckResultTest extends TestCase
{
    public function testOkFactoryCreatesSuccessfulResult(): void
    {
        $result = CheckResult::ok('postgres', 'ok', 12.5);

        self::assertTrue($result->isOk());
        self::assertFalse($result->isFailed());
        self::assertSame('postgres', $result->name);
    }

    public function testFailedFactoryCreatesFailedResult(): void
    {
        $result = CheckResult::failed('redis', 'timeout', 150.2);

        self::assertTrue($result->isFailed());
        self::assertFalse($result->isOk());
        self::assertSame('timeout', $result->message);
    }
}

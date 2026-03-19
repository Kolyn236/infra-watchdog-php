<?php

declare(strict_types=1);

namespace InfraWatchdog\Infrastructure\Check;

use InfraWatchdog\Domain\Check\CheckInterface;
use InfraWatchdog\Domain\Result\CheckResult;

final readonly class PdoCheck implements CheckInterface
{
    public function __construct(
        private \PDO $pdo,
        private string $name = 'pdo',
        private string $query = 'SELECT 1',
    ) {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function check(): CheckResult
    {
        $start = microtime(true);

        try {
            $statement = $this->pdo->query($this->query);

            if ($statement === false) {
                return CheckResult::failed(
                    name: $this->name(),
                    message: 'Database query failed.',
                    durationMs: $this->durationMs($start),
                );
            }

            $statement->fetch();

            return CheckResult::ok(
                name: $this->name(),
                message: 'Database connection is available.',
                durationMs: $this->durationMs($start),
            );
        } catch (\Throwable $exception) {
            return CheckResult::failed(
                name: $this->name(),
                message: $exception->getMessage(),
                durationMs: $this->durationMs($start),
                context: [
                    'exception_class' => $exception::class,
                ],
            );
        }
    }

    private function durationMs(float $start): float
    {
        return (microtime(true) - $start) * 1000;
    }
}

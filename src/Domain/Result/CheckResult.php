<?php

declare(strict_types=1);

namespace InfraWatchdog\Domain\Result;

final readonly class CheckResult
{
    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        public string $name,
        public CheckStatus $status,
        public string $message,
        public float $durationMs,
        public array $context = [],
    ) {
    }

    /**
     * @param array<string, mixed> $context
     */
    public static function ok(
        string $name,
        string $message,
        float $durationMs,
        array $context = [],
    ): self {
        return new self($name, CheckStatus::Ok, $message, $durationMs, $context);
    }

    /**
     * @param array<string, mixed> $context
     */
    public static function failed(
        string $name,
        string $message,
        float $durationMs,
        array $context = [],
    ): self {
        return new self($name, CheckStatus::Failed, $message, $durationMs, $context);
    }

    public function isOk(): bool
    {
        return $this->status === CheckStatus::Ok;
    }

    public function isFailed(): bool
    {
        return $this->status === CheckStatus::Failed;
    }
}

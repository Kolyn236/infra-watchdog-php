<?php

declare(strict_types=1);

namespace InfraWatchdog\Domain\Result;

final readonly class CheckCollectionResult
{
    /**
     * @param list<CheckResult> $results
     */
    public function __construct(
        public array $results,
    ) {
    }

    public function isSuccessful(): bool
    {
        foreach ($this->results as $result) {
            if ($result->isFailed()) {
                return false;
            }
        }

        return true;
    }

    public function count(): int
    {
        return count($this->results);
    }

    public function failedCount(): int
    {
        $count = 0;

        foreach ($this->results as $result) {
            if ($result->isFailed()) {
                $count++;
            }
        }

        return $count;
    }
}

<?php

declare(strict_types=1);

namespace InfraWatchdog\Infrastructure\Check;

use InfraWatchdog\Domain\Check\CheckInterface;
use InfraWatchdog\Domain\Result\CheckResult;

final readonly class HttpCheck implements CheckInterface
{
    public function __construct(
        private string $url,
        private string $name = 'http',
        private int $timeoutSeconds = 3,
        private string $method = 'GET',
        private int $minExpectedStatus = 200,
        private int $maxExpectedStatus = 299,
    ) {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function check(): CheckResult
    {
        $start = microtime(true);
        $headers = $this->fetchHeaders();
        $statusCode = $this->extractStatusCode($headers);

        if ($statusCode === null) {
            return CheckResult::failed(
                name: $this->name(),
                message: 'Could not determine HTTP status code.',
                durationMs: $this->durationMs($start),
                context: ['url' => $this->url],
            );
        }

        if ($statusCode < $this->minExpectedStatus || $statusCode > $this->maxExpectedStatus) {
            return CheckResult::failed(
                name: $this->name(),
                message: sprintf('Unexpected HTTP status code: %d', $statusCode),
                durationMs: $this->durationMs($start),
                context: [
                    'url' => $this->url,
                    'status_code' => $statusCode,
                ],
            );
        }

        return CheckResult::ok(
            name: $this->name(),
            message: sprintf('HTTP endpoint responded with status %d.', $statusCode),
            durationMs: $this->durationMs($start),
            context: [
                'url' => $this->url,
                'status_code' => $statusCode,
            ],
        );
    }

    /**
     * @return list<string>|false
     */
    private function fetchHeaders(): array|false
    {
        $context = stream_context_create([
            'http' => [
                'method' => $this->method,
                'timeout' => $this->timeoutSeconds,
                'ignore_errors' => true,
            ],
        ]);

        return @get_headers($this->url, true, $context) ?: false;
    }

    /**
     * @param list<string>|false $headers
     */
    private function extractStatusCode(array|false $headers): ?int
    {
        if ($headers === false || $headers === []) {
            return null;
        }

        $firstLine = $headers[0] ?? null;

        if (!is_string($firstLine)) {
            return null;
        }

        if (!preg_match('/\s(\d{3})\s/', $firstLine, $matches)) {
            return null;
        }

        return (int) $matches[1];
    }

    private function durationMs(float $start): float
    {
        return (microtime(true) - $start) * 1000;
    }
}

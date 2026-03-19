# Infra Watchdog PHP

Framework-agnostic PHP package for infrastructure health checks.

## v0.1 scope

This first version focuses on a clean core:

- contracts for checks and reporters;
- immutable check results;
- sequential runner;
- basic checks for PDO and HTTP;
- PSR-3 logger reporter;
- plain PHP usage.

## Why this package exists

Many applications fail late and noisily: a cron starts, a worker boots, a long command begins, and only then it becomes obvious that PostgreSQL, Redis, or an external API is down.

This package gives applications a simple pre-flight layer.

## Installation

```bash
composer require yourname/infra-watchdog-php
```

## Quick start

```php
use InfraWatchdog\Application\Runner\CheckRunner;
use InfraWatchdog\Infrastructure\Check\HttpCheck;
use InfraWatchdog\Infrastructure\Check\PdoCheck;
use InfraWatchdog\Infrastructure\Reporter\PsrLoggerFailureReporter;

$runner = new CheckRunner(
    checks: [
        new PdoCheck($pdo, 'postgres'),
        new HttpCheck('https://example.com/health'),
    ],
    reporter: new PsrLoggerFailureReporter($logger),
);

$results = $runner->run();

if ($runner->hasFailures($results)) {
    exit(1);
}
```

## Package structure

```text
src/
  Domain/
    Check/
    Result/
  Application/
    Runner/
  Infrastructure/
    Check/
    Reporter/
```

## Roadmap

### v0.1
- Core contracts and runner
- PDO check
- HTTP check
- Logger reporter
- Tests and docs

### v0.2
- Symfony bridge
- console command
- JSON formatter/output

### v0.3
- Redis and RabbitMQ checks
- retries and richer reporting

## Development

```bash
composer install
composer test
composer analyse
```

### Development (Docker)

```bash
docker compose up -d --build
docker compose exec php composer install
docker compose exec php composer test
docker compose exec php composer analyse
```

# Laravel Integration Guide

## Installation

Add this package to your Laravel project:

```bash
composer require yourname/infra-watchdog-php
```

## Setup

### 1. Create a Service Provider

Create `app/Providers/InfraWatchdogServiceProvider.php`:

```php
<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use InfraWatchdog\Application\Runner\CheckRunner;
use InfraWatchdog\Bridge\Laravel\Command\HealthCheckCommand;
use InfraWatchdog\Domain\Check\FailureReporterInterface;
use InfraWatchdog\Infrastructure\Reporter\NullFailureReporter;
use InfraWatchdog\Infrastructure\Reporter\PsrLoggerFailureReporter;

class InfraWatchdogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(FailureReporterInterface::class, function ($app) {
            // Use PsrLoggerFailureReporter to log failures
            return new PsrLoggerFailureReporter($app->make('log'));
        });

        $this->app->singleton(CheckRunner::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                HealthCheckCommand::class,
            ]);
        }
    }
}
```

### 2. Register the Service Provider

Add the provider to `config/app.php`:

```php
'providers' => [
    // ...
    App\Providers\InfraWatchdogServiceProvider::class,
],
```

### 3. Create a Factory Class (Optional)

Create `app/Infrastructure/HealthCheckFactory.php` to configure your checks:

```php
<?php

namespace App\Infrastructure;

use InfraWatchdog\Application\Runner\CheckRunner;
use InfraWatchdog\Domain\Result\CheckCollectionResult;
use InfraWatchdog\Infrastructure\Check\PdoCheck;
use InfraWatchdog\Infrastructure\Check\HttpCheck;

class HealthCheckFactory
{
    public function __construct(private CheckRunner $runner) {}

    public function runChecks(): CheckCollectionResult
    {
        $this->runner->addCheck(new PdoCheck(
            name: 'database',
            pdo: app('db')->connection()->getPdo(),
            query: 'SELECT 1',
        ));

        $this->runner->addCheck(new HttpCheck(
            name: 'api',
            url: config('app.url') . '/health',
            expectedStatusCode: 200,
        ));

        return $this->runner->run();
    }

    public function hasFailures(CheckCollectionResult $result): bool
    {
        return $result->hasFailures();
    }
}
```

### 4. Update the Service Provider

Modify the service provider to use the factory:

```php
public function boot(): void
{
    if ($this->app->runningInConsole()) {
        $factory = new \App\Infrastructure\HealthCheckFactory(
            $this->app->make(CheckRunner::class),
        );

        $this->commands([
            new HealthCheckCommand(
                runner: fn () => $factory->runChecks(),
                hasFailures: fn ($result) => $factory->hasFailures($result),
            ),
        ]);
    }
}
```

## Usage

Run the health checks command:

```bash
php artisan infra-watchdog:check
```

### Output Examples

**Success:**
```
All infrastructure checks passed.
```

**Failure:**
```
Infrastructure checks failed.

 Status  Check    Message              
 Failed  database Connection timeout   
 Failed  cache    Redis is unavailable 
```

## Available Checks

### PdoCheck

Verifies database connectivity:

```php
new PdoCheck(
    name: 'postgres',
    pdo: $pdo,
    query: 'SELECT 1',
)
```

### HttpCheck

Verifies HTTP endpoint availability:

```php
new HttpCheck(
    name: 'api',
    url: 'https://api.example.com/health',
    expectedStatusCode: 200,
)
```

### Custom Checks

Implement the `CheckInterface`:

```php
<?php

namespace App\Infrastructure;

use InfraWatchdog\Domain\Check\CheckInterface;
use InfraWatchdog\Domain\Result\CheckResult;

class RedisCheck implements CheckInterface
{
    public function __construct(private \Redis $redis) {}

    public function run(): CheckResult
    {
        try {
            $start = microtime(true);
            $this->redis->ping();
            $duration = microtime(true) - $start;

            return CheckResult::ok('redis', 'Redis is available', $duration);
        } catch (\Exception $e) {
            return CheckResult::failed('redis', $e->getMessage(), 0);
        }
    }
}
```

## Testing

Run the unit tests:

```bash
composer test
```

Run only Laravel bridge tests:

```bash
phpunit tests/Bridge/Laravel/
```

## Comparison with Symfony

| Feature | Symfony | Laravel |
|---------|---------|---------|
| Command | `HealthCheckCommand extends Symfony\Console\Command\Command` | `HealthCheckCommand extends Illuminate\Console\Command` |
| Execution | `execute(Input, Output): int` | `handle(): int` |
| Command Name | `protected static string $defaultName` | `protected string $signature` |
| Output | `$output->writeln()` | `$this->info()`, `$this->error()` |
| Registration | Via `LoaderInterface` | Via `ServiceProvider::commands()` |

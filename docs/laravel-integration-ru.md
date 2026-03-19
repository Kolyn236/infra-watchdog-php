# Руководство интеграции Laravel

## Установка

Добавьте этот пакет в ваш проект Laravel:

```bash
composer require yourname/infra-watchdog-php
```

## Настройка

### 1. Создание Service Provider

Создайте `app/Providers/InfraWatchdogServiceProvider.php`:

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
            // Используйте PsrLoggerFailureReporter для логирования ошибок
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

### 2. Регистрация Service Provider

Добавьте провайдер в `config/app.php`:

```php
'providers' => [
    // ...
    App\Providers\InfraWatchdogServiceProvider::class,
],
```

### 3. Создание класса Factory (опционально)

Создайте `app/Infrastructure/HealthCheckFactory.php` для настройки проверок:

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

### 4. Обновление Service Provider

Модифицируйте service provider для использования factory:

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

## Использование

Запустите команду проверки здоровья инфраструктуры:

```bash
php artisan infra-watchdog:check
```

### Примеры вывода

**Успех:**
```
All infrastructure checks passed.
```

**Ошибка:**
```
Infrastructure checks failed.

 Status  Check    Message              
 Failed  database Connection timeout   
 Failed  cache    Redis is unavailable 
```

## Доступные проверки

### PdoCheck

Проверяет подключение к базе данных:

```php
new PdoCheck(
    name: 'postgres',
    pdo: $pdo,
    query: 'SELECT 1',
)
```

### HttpCheck

Проверяет доступность HTTP endpoint:

```php
new HttpCheck(
    name: 'api',
    url: 'https://api.example.com/health',
    expectedStatusCode: 200,
)
```

### Пользовательские проверки

Реализуйте интерфейс `CheckInterface`:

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

## Тестирование

Запустите unit тесты:

```bash
composer test
```

Запустите только тесты Laravel bridge:

```bash
phpunit tests/Bridge/Laravel/
```

## Сравнение с Symfony

| Функция | Symfony | Laravel |
|---------|---------|---------|
| Команда | `HealthCheckCommand extends Symfony\Console\Command\Command` | `HealthCheckCommand extends Illuminate\Console\Command` |
| Выполнение | `execute(Input, Output): int` | `handle(): int` |
| Имя команды | `protected static string $defaultName` | `protected string $signature` |
| Вывод | `$output->writeln()` | `$this->info()`, `$this->error()` |
| Регистрация | Через `LoaderInterface` | Через `ServiceProvider::commands()` |

# Infra Watchdog PHP

Framework-агностический PHP пакет для проверки здоровья инфраструктуры.

## Область v0.1

Первая версия сосредоточена на чистом ядре:

- контракты для проверок и репортеров;
- неизменяемые результаты проверок;
- последовательный runner;
- базовые проверки для PDO и HTTP;
- PSR-3 логгер репортер;
- простое использование на чистом PHP.

## Зачем нужен этот пакет

Многие приложения выходят из строя поздно и шумно: cron задача запускается, воркер стартует, долгая команда начинает выполняться, и только тогда становится ясно, что PostgreSQL, Redis или внешний API недоступны.

Этот пакет предоставляет приложениям простой слой предварительной проверки.

## Установка

```bash
composer require yourname/infra-watchdog-php
```

## Быстрый старт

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

## Структура пакета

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

## Архитектура

Package построен на принципах Clean Architecture с разделением на слои:

### Domain (Домен)
Содержит чистые контракты и модели результатов:
- `CheckInterface` — интерфейс для всех проверок
- `FailureReporterInterface` — интерфейс для репортеров
- `CheckResult` и `CheckCollectionResult` — модели результатов

### Application (Приложение)
Орхестрирует выполнение проверок:
- `CheckRunner` — главный оркестратор, выполняет проверки и триггерит репортинг

### Infrastructure (Инфраструктура)
Конкретные реализации:
- `PdoCheck` — проверка базы данных через PDO
- `HttpCheck` — проверка доступности HTTP endpoint
- `PsrLoggerFailureReporter` — логирование ошибок через PSR-3
- `NullFailureReporter` — репортер-заглушка

## Доступные проверки

### PdoCheck
Проверяет подключение к базе данных:
```php
new PdoCheck($pdo, 'postgresql', 'SELECT 1')
```

### HttpCheck
Проверяет доступность HTTP сервиса:
```php
new HttpCheck('https://api.example.com/health', 200)
```

## Интеграция с фреймворками

### Symfony
Используйте Symfony команду для запуска проверок в консоли.
См. документацию в `docs/symfony-integration.md`

### Laravel
Используйте Artisan команду для запуска проверок.
См. документацию в `docs/laravel-integration-ru.md`

## Примеры использования

### Базовое использование в приложении

```php
use InfraWatchdog\Application\Runner\CheckRunner;
use InfraWatchdog\Infrastructure\Check\PdoCheck;
use InfraWatchdog\Infrastructure\Check\HttpCheck;
use InfraWatchdog\Infrastructure\Reporter\NullFailureReporter;

// Создаем проверки
$checks = [
    new PdoCheck($connection->getPdo(), 'mysql'),
    new HttpCheck('https://api.example.com/status', 200),
];

// Создаем runner с репортером
$runner = new CheckRunner($checks, new NullFailureReporter());

// Запускаем проверки
$results = $runner->run();

// Проверяем результаты
foreach ($results->results as $result) {
    echo sprintf(
        "[%s] %s: %s (%.2fs)\n",
        $result->status->name,
        $result->name,
        $result->message,
        $result->duration,
    );
}
```

### Пользовательская проверка

```php
use InfraWatchdog\Domain\Check\CheckInterface;
use InfraWatchdog\Domain\Result\CheckResult;

class RedisCheck implements CheckInterface
{
    public function __construct(private Redis $redis) {}

    public function run(): CheckResult
    {
        try {
            $start = microtime(true);
            $this->redis->ping();
            $duration = microtime(true) - $start;
            
            return CheckResult::ok('redis', 'Redis is available', $duration);
        } catch (Exception $e) {
            return CheckResult::failed('redis', $e->getMessage(), 0);
        }
    }
}
```

## Дорожная карта

### v0.1 ✅
- Контракты и runner ядра
- Проверка PDO
- Проверка HTTP
- Логгер репортер
- Тесты и документация

### v0.2 🔄
- Symfony bridge
- Консольная команда для Symfony
- JSON форматер/вывод

### v0.3 (планируется)
- Проверки Redis и RabbitMQ
- Механизм повторов и расширенный репортинг
- Laravel bridge ✅

## Разработка

### Без Docker

```bash
composer install
composer test
composer analyse
```

### С Docker

```bash
docker compose up -d --build
docker compose exec php composer install
docker compose exec php composer test
docker compose exec php composer analyse
```

### Запуск конкретных тестов

```bash
# Все тесты
composer test

# Только unit тесты
composer test:unit

# Интеграционные тесты
composer test:integration

# Статический анализ
composer analyse
```

## Требования

- PHP 8.2+
- PSR-3 Logger Interface (опционально для логирования)

## Лицензия

MIT

## Как внести вклад

Приветствуются pull requests с улучшениями, новыми проверками и интеграциями. Пожалуйста, убедитесь, что:

1. Код проходит существующие тесты
2. Код анализируется статическим анализатором (PHPStan)
3. Добавлены тесты для новых функций
4. Добавлена документация

# v0.1 implementation plan

## 1. Core model
- Define status enum.
- Define immutable result DTOs.
- Define contracts for checks and failure reporters.

## 2. Runner
- Execute checks in sequence.
- Catch unexpected exceptions from checks.
- Aggregate summary result.
- Report only failures.

## 3. Infrastructure checks
- `PdoCheck` using `SELECT 1`.
- `HttpCheck` using `HEAD` or `GET` and configurable expected status range.

## 4. Reporters
- Null reporter.
- PSR-3 logger reporter.

## 5. Quality
- Unit tests for result model and runner.
- Integration-like tests for HTTP check with a local PHP server in the future.
- PHPStan and PHPUnit configuration.

## 6. Release package
- README.
- architecture notes.
- roadmap.
- GitHub Actions.

# Architecture notes for v0.1

## Goals

v0.1 is intentionally small. The main goal is not feature count, but a clean package core that can survive future growth.

## Layers

### Domain
Pure contracts and result model.

- `CheckInterface`
- `FailureReporterInterface`
- `CheckStatus`
- `CheckResult`
- `CheckCollectionResult`

This layer must not depend on frameworks.

### Application
Orchestration.

- `CheckRunner`

The runner executes checks, aggregates results, and triggers reporting for failed checks.

### Infrastructure
Concrete implementations.

- `PdoCheck`
- `HttpCheck`
- `NullFailureReporter`
- `PsrLoggerFailureReporter`

Infrastructure depends on PHP extensions or third-party interfaces, but not on a specific framework.

## Why there is no Bridge yet

For v0.1 the package stays framework-agnostic. A `Bridge/` folder would be premature until there is at least one real integration. The first bridge should likely be Symfony in v0.2.

## Extension direction

The core is designed so later versions can add:

- formatters;
- console commands;
- health endpoints;
- framework integrations;
- async or parallel execution;
- retries and timeout policies.

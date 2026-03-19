# Risks and trade-offs for v0.1

## 1. False sense of health
A successful `SELECT 1` does not mean the whole application is healthy. It only proves a narrow dependency path works.

Mitigation: document clearly that each check is scoped and explicit.

## 2. Blocking I/O
HTTP and database checks are blocking operations.

Mitigation: keep v0.1 sequential and simple, then add timeout and possibly parallel strategies later.

## 3. Timeout handling in plain PHP
Native PHP timeout behavior differs by transport and extension.

Mitigation: start with conservative defaults and explicit stream context options for HTTP.

## 4. Over-design too early
It is easy to over-abstract and build bridges before real integrations exist.

Mitigation: keep v0.1 limited to core plus plain PHP use.

## 5. Test fragility
Network-based tests are often flaky.

Mitigation: keep most tests unit-level and use deterministic doubles.

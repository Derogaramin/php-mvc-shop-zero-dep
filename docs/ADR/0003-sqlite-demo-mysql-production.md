# ADR-0003: SQLite for demo, MySQL schema for production

- **Status**: Accepted
- **Date**: 2026-11-28
- **Deciders**: Council Database (T-006)

## Context

Sandbox lacks a MySQL server. The user chose "SQLite (demo) + MySQL schema
for production". Migrations must work on both dialects without branching code.

## Decision

- `config/database.php` reads `DB_DRIVER` env var (`sqlite` default).
- `Database` scaffold exposes `isSqlite()` / `isMysql()` for dialect detection.
- Migrations are PHP classes returning SQL arrays keyed by dialect:
  ```php
  return [
      'sqlite' => 'CREATE TABLE ... (id INTEGER PRIMARY KEY AUTOINCREMENT, ...)',
      'mysql'  => 'CREATE TABLE ... (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, ...) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
  ];
  ```
- Demo SQLite DB at `storage/database.sqlite` (gitignored).
- Production MySQL connection string in `.env.example`.

## Rationale

- SQLite demo lets Playwright inspect the store out-of-the-box.
- MySQL schema carries `utf8mb4`, `BIGINT UNSIGNED`, `InnoDB`, `COLLATE` —
  required for production scale.
- Single migration file, dialect-aware, avoids drift between demo and prod.

## Consequences

- **Positive**: One migration runner, two production-quality outputs.
- **Positive**: Tests can run on either driver.
- **Negative**: Migration author must write SQL twice (SQLite + MySQL) —
  acceptable cost for the runtime guarantee.

## Alternatives considered

1. **MySQL only** — rejected: sandbox has no MySQL server; Playwright
   inspection impossible without Docker.
2. **Abstract SQL via query builder** — rejected: would be a vendor library
   (violates ADR-0002); raw SQL with dialect branches is more honest.

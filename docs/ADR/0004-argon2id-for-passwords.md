# ADR-0004: Argon2id for passwords

- **Status**: Accepted
- **Date**: 2026-11-28
- **Deciders**: Council Security (T-001)

## Context

Skill hard-constraint #9 mandates `password_hash(PASSWORD_ARGON2ID)`.
md5/sha1 are explicitly forbidden. The store has 3 password-bearing
surfaces: customer registration, customer login, admin login.

## Decision

- All password hashing via `password_hash($plain, PASSWORD_ARGON2ID)`.
- Verification via `password_verify($plain, $hash)`.
- Memory cost: PHP defaults (`PASSWORD_ARGON2_DEFAULT_MEMORY_COST`).
- Time cost: PHP defaults.
- Threads: PHP defaults.
- No rehash-on-login logic yet — all hashes start at modern cost.

## Rationale

- Argon2id is the OWASP-recommended algorithm and resists GPU/ASIC attacks
  better than bcrypt.
- Built into PHP 8.3 core (ext-openssl + ext-sodium available in our binary).
- No third-party library needed → compatible with ADR-0002.

## Consequences

- **Positive**: Every password hash is `argon2id$...` — auditable.
- **Positive**: `tests/security-audit.php` will catch any future drift to md5.
- **Negative**: Higher CPU per login than bcrypt (~50ms vs ~10ms on test box).
  Acceptable for login rate of <10/sec on shared hosting.

## Alternatives considered

1. **bcrypt** — older PHC winner, still acceptable by OWASP but Argon2id is
   strictly stronger.
2. **PBKDF2** — only if ext-sodium absent; not our case.

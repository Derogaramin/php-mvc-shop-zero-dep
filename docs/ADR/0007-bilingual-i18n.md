# ADR-0007: Bilingual i18n via array dictionaries

- **Status**: Accepted
- **Date**: 2026-11-28
- **Deciders**: Council Frontend (T-008)

## Context

User chose "دوزبانه" (bilingual fa/en). Default fa with RTL layout; user
can switch to en (LTR) via `/lang/{lang}` and choice persists in session.

## Decision

- Two PHP files return arrays: `src/i18n/fa.php`, `src/i18n/en.php`.
- `Core/Lang::t(string $key, array $vars = []): string`:
  - Loads current dict from session-stored lang.
  - Falls back to fa if key missing in current dict, then to the key itself.
  - Interpolates `{name}` placeholders via `strtr`.
- Layout reads `dir` attribute from `Lang::current()` ('rtl' for fa, 'ltr'
  for en).
- Product title/description: stored as `title_fa`/`title_en` columns; models
  return the right column based on current lang.
- Currency: fa → IRR (Toman, integer); en → USD (formatted `number_format`
  with 2 decimals). Conversion: hardcoded 1 USD = 60,000 IRR (display only).

## Rationale

- Array dictionaries are the simplest possible i18n mechanism.
- No `.po`/`.mo` parsing (would need ext-gettext — not always available on
  shared hosting).
- Falls back gracefully — missing translations do not crash.

## Consequences

- **Positive**: Translations live in version control, diffable.
- **Positive**: No binary catalog files; no `msgfmt`.
- **Negative**: Adding a third language requires editing every View to
  switch column — acceptable for fa/en scope.

## Alternatives considered

1. **gettext** — rejected: ext-gettext not in our PHP binary by default.
2. **JSON files** — equivalent to PHP arrays but slower to load; rejected.
3. **DB-driven translations** — over-engineering for 2 languages.

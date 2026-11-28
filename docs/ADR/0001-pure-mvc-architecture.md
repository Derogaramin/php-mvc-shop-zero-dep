# ADR-0001: Pure MVC architecture

- **Status**: Accepted
- **Date**: 2026-11-28
- **Deciders**: Council Architect (T-000)
- **Profile**: full

## Context

The user requested a production-ready e-commerce store with **MVC architecture
only**. The php-zero-dep skill provides scaffolds for HMVC dispatcher, command
bus, query bus, and event store — all tempting abstractions for a store with
admin + checkout + payment concerns.

## Decision

Use **pure MVC**: one Router dispatching to Controllers, which call Models and
render Views through a single `View::render()` helper. No HMVC modules, no
command/query bus, no event store, no service locator beyond a tiny DI
container for the four wired singletons (Database, View, Logger, Router).

## Rationale

- The user explicitly constrained scope to MVC; adding more patterns violates
  the constraint even if they appear "cleaner".
- Store size (10 tables, ~20 routes) does not justify CQRS or event sourcing.
- HMVC modules shine when multiple independent sub-apps share a layout;
  Bazarche's admin is a thin layer on the same catalog.
- Fewer abstractions → faster onboarding → easier review.

## Consequences

- **Positive**: Code is readable in one pass; controller → model → view is the
  only path; no hidden indirection.
- **Positive**: Testing surface smaller — one Router, one Dispatcher, one
  View engine.
- **Negative**: Cross-cutting logic (e.g., sending order confirmation email)
  lives in Controllers or Services rather than an event subscriber. Acceptable
  for now; can be revisited in v0.2.
- **Negative**: Admin and storefront share Controllers namespace with a simple
  `admin/` subnamespace prefix rather than a module boundary.

## Alternatives considered

1. **HMVC** — admin as separate module dispatched via `HmvcDispatcher`. Rejected:
   skill scaffold is more code than the admin needs.
2. **CQRS** — separate `PlaceOrderCommand` / `OrderQuery`. Rejected: store
   read/write ratio is not high enough to justify two buses.
3. **Event-sourced orders** — `event_store.php` for order state machine.
   Rejected: inventory decrement is the only state mutation; not worth the
   complexity.

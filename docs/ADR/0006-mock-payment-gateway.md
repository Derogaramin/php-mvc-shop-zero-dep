# ADR-0006: Mock payment gateway with HMAC callback

- **Status**: Accepted
- **Date**: 2026-11-28
- **Deciders**: Council Integration (T-009)

## Context

The user picked "payment gateway (mock)" — a realistic bridge to a real
bank gateway without exposing bank credentials in a public repo. Skill
hard-constraint #13 (`No API hallucination`) forbids guessing a real bank
API.

## Decision

Implement `Services/PaymentGateway.php` with two methods:

```php
PaymentGateway::initiate(int $orderId, int $amountIrr): string
    // Returns: /payment/mock-redirect?order_id=ID&amount=AMT&sig=HMAC

PaymentGateway::verifyCallback(array $query): array
    // Verifies ?sig via hash_equals(expected, query)
    // Returns: ['ok' => bool, 'order_id' => int, 'gateway_ref' => string]
```

- Signature: `HMAC-SHA256("order_id={ID}&amount={AMT}", GATEWAY_SECRET)`.
- `mock-redirect` view shows a fake bank page with a "pay" button that
  POSTs back to `/payment/callback`.
- Callback is **idempotent**: a second hit with same `gateway_ref` returns
  the same response without creating a second payment row.

## Rationale

- Mocked, not real: keeps repo safe for public demo.
- HMAC-signed callback matches the real-world pattern ( Iranian banks
  typically return a `Sign` field computed as HMAC-SHA256 / RSA-SHA1 over
  the callback fields).
- Interface (`initiate`/`verifyCallback`) is the contract a real gateway
  adapter will implement — drop-in replacement.

## Consequences

- **Positive**: Payment flow is end-to-end testable with Playwright.
- **Positive**: Real gateway integration is a code change, not an
  architectural change.
- **Negative**: Mock always approves — no declined-card test scenario in v0.1.
  Will be addressed in v0.2 with a `?decline=1` flag.

## Alternatives considered

1. **Skip payment entirely** — rejected: requirements CO-04..10 demand it.
2. **Real bank sandbox (e.g., nextpay, zarinpal)** — rejected: API keys
   cannot be safely rotated in a public repo; would also violate skill
   constraint #13 (no MCP consultation done).

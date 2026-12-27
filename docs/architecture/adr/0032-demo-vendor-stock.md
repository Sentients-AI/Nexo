# ADR-0032: Vendor stock adjustments and history in the isolated demo

- **Number:** 0032
- **Status:** Accepted (owner, 2026-12-27)
- **Date:** 2026-12-27
- **Decision owner:** Project owner

## Context

Demo checkout, cancellation and returns already update stock_levels and
record order-related changes in demo_movements. Seeded balances predate
the journal. ADR-0014 remains proposed. This decision covers only the
isolated demo and guarded tests under ADR-0026.

## Problem

How can a vendor record deliveries, damage and physical counts without
overwriting concurrent activity or making reserved goods unavailable?

## Decision drivers

Protect reservations, prevent duplicate adjustments, preserve vendor
isolation and make changes traceable to their source.

## Considered alternatives

Editing on-hand totals directly loses concurrent changes. Reusing an
order ID for a manual adjustment misrepresents its origin. Reconstructing
historical receipts from current totals would invent events.

## Decision

Let active owners, managers and fulfilment members of an approved store
see its stocked variants and movement history and adjust quantities.
Recheck actor, membership, permission and variant ownership in the
transaction. Never derive the store from submitted data. Keep platform
staff access unchanged.

Show SKU, on-hand, reserved and available quantities in English, Malay
and Arabic. Accept positive whole units for receipts and damage, signed
nonzero corrections, or an absolute nonnegative physical count. Require
a reason. Derive the direction for receipts and damage on the server.

Lock the scoped stock row. Apply deltas to the latest balance. For a
physical count, compare the submitted version with the locked version.
Return HTTP 409 with current quantities on a mismatch and require a new
confirmation. Reject overflow and any result below reserved, showing the
reserved quantity. Never edit reservations. Increment the version on
each change.

Write an immutable adjustment and transactional audit entry together
with the balance change. Record the store, variant, actor, type, reason,
signed delta, before and after counts, time and request reference.
Enforce a unique request reference per store. Replaying the same actor,
variant and payload returns the prior result without applying it twice.
Reject conflicting reuse without revealing another actor's data.

Show paginated per-variant history combining adjustments and existing
order movements. Scope both sources through the store's stock rows.
Show order events as automated movements without exposing customer
details. Display any earlier balance as a derived opening balance equal
to current stock less all recorded deltas, calculated separately for
on-hand and reserved. Never label it as a verified historical receipt.

## Positive consequences

Vendors can reconcile a physical count and identify the reason for
each manual change without modifying order history.

## Negative consequences

Older movements lack individual attribution. A derived opening balance
cannot independently prove the accuracy of the original seed.

## Risks

A stale count or retried submission can corrupt availability. A failed
audit write must roll back both the adjustment and the stock update.

## Testing implications

Cover cross-store attempts, revoked roles, replay, conflicting requests,
reserved floors, stale counts, concurrent checkout and rollback. Verify
movement totals from known starting fixtures through adjustments,
payment, cancellation and resellable returns. Exercise all three locales.

## Migration implications

Add an Inventory-owned demo_stock_adjustments table with scoped variant
integrity and a unique store/request key. Preserve stock_levels and
demo_movements. No historical data rewrite or reseeding is required.

## Related

ADR-0003, ADR-0026, ADR-0027, ADR-0029, ADR-0030, FR-INV-05 and FR-INV-06.

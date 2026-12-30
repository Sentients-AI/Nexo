# ADR-0033: Low-stock alerts in the demo vendor dashboard

- **Number:** 0033
- **Status:** Accepted (owner, 2026-12-30)
- **Date:** 2026-12-29
- **Decision owner:** Project owner

## Context

FR-INV-07 calls for a threshold per variant. ADR-0032 gives vendors a
stock list and movement history. The list already distinguishes units
available to sell, fully reserved stock and sold-out variants.

## Problem

How can a store see which SKUs need replenishment when unpaid orders
temporarily reserve units?

## Decision drivers

Use current availability, keep each store's settings private and preserve
the meaning of stock counts and movement history.

## Considered alternatives

An on-hand threshold misses shortages caused by reservations. One
store-wide threshold treats slow and fast sellers alike. Persisting a
separate alert flag would require every stock change to keep it in sync.

## Decision

Limit this feature to the isolated demo and guarded tests. Use the same
active owners, managers and fulfilment members of approved stores as
ADR-0032. Recheck membership, role, store and variant on reads and writes.

Let these members set a whole-number threshold per stocked variant, from
zero through the maximum unsigned stock quantity. Clearing it disables
alerts. Leave existing and new variants unconfigured by default.

Calculate availability as on-hand minus reserved. Include a configured
variant when availability is at or below its threshold. A threshold of
zero therefore flags only variants with no units available. For example,
ten units on hand with eight reserved trigger a threshold of two. Releasing
one reserved unit clears that alert on the next read.

Show the number of matching SKUs on the vendor dashboard. Link it to a
low-stock filter that combines with SKU search before pagination. Use the
same predicate for the count, list and badge. Preserve the distinction
between fully reserved and sold out. Show available units and the threshold
in English, Malay and Arabic. Do not send email or schedule background jobs.

Lock the scoped stock row when saving. Compare the previously displayed
threshold with the stored value, including null. Return HTTP 409 and the
current setting on conflict. Treat an unchanged setting as a no-op. Audit
each change with actor, store, variant and old and new values in the same
transaction. Leave quantities, the physical count version, reservations
and movement history unchanged.

## Positive consequences

Vendors can open the dashboard count to see exactly which SKUs need
attention. Replenishment and released reservations clear alerts on read.

## Negative consequences

Dashboard counts can change between visits as orders reserve stock.
Stores must configure thresholds before any alerts appear.

## Risks

A missing threshold must never be interpreted as zero. Unauthorized
users must see neither stock counts nor thresholds.

## Testing implications

Cover null, zero, equality, overflow, negative and fractional input,
reservation and release, replenishment, stale settings, audit rollback,
cross-store isolation, revoked roles, pagination and all three locales.
Verify that editing a threshold cannot invalidate a physical count.

## Migration implications

Add one nullable unsigned integer column named low_stock_threshold to
stock_levels. No backfill or changes to existing quantities are required.

## Related

ADR-0026, ADR-0032, FR-INV-07 and the inventory lifecycle.

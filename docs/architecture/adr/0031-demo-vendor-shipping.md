# ADR-0031: Vendor shipping settings in the isolated demo

- **Number:** 0031
- **Status:** Accepted (owner, 2026-12-27)
- **Date:** 2026-12-24
- **Decision owner:** Project owner

## Context

ADR-0026 seeds rates for two Malaysian zones. Checkout already quotes
each store independently, but vendors cannot change those defaults.

## Problem

How can a store change its delivery coverage and prices without silently
changing a buyer's total or another store's settings?

## Decision drivers

Preserve vendor isolation, accurate quotes and historical order totals.

## Considered alternatives

Keeping seed-only rates prevents vendors from setting their own fees.
Separate thresholds per zone would diverge from FR-SHP-01.

## Decision

In the isolated demo and guarded tests, let active vendor owners and
managers view and edit shipping for their selected store. Recheck the
membership, role and vendor context on the server for reads and writes.
Deny other roles. Keep platform staff access unchanged.

Offer Peninsular Malaysia and East Malaysia independently. An enabled
zone requires a nonnegative flat fee. Zero means free delivery. Disabling
a zone removes its rate and blocks checkout to that zone for this store,
even if the buyer meets the free-shipping threshold. Identify the store
in the checkout error. Allow both zones to be disabled with a warning.

Accept one optional positive free-shipping threshold across enabled
zones. Blank means no threshold. With both zones disabled, clear the
threshold. Validate MYR inputs to two decimal places and store integer
sen within column limits. Apply the threshold inclusively to the store's
goods subtotal before discounts.

Save both zones atomically. Serialize edits per vendor, reject stale
forms and audit the actor and before/after rates in the transaction.
Preserve ADR-0026 defaults for initial setup only. Reseeding must not
restore disabled rates. Revalidate at placement, returning HTTP 409
for stale quotes. Preserve placed orders and their refund snapshots.

## Positive consequences

Vendors can set prices and coverage without operator intervention.

## Negative consequences

A vendor disabling both zones cannot receive new orders and must
re-enter any threshold when resuming delivery.

## Risks

Missing rates and free rates have different meanings. A concurrent edit
must never produce a checkout combining old and new settings.

## Testing implications

Cover role and store boundaries, stale edits, exact sen conversion, zero
fees, missing rates, reseeding, threshold equality, checkout races and
unchanged prior orders. Exercise English, Malay and Arabic forms.

## Migration implications

Reuse demo_rates keyed by vendor and zone. Store the same nullable
threshold on each enabled row. No schema change is needed.

## Related

ADR-0003, ADR-0026, FR-SHP-01 and FR-SHP-02.

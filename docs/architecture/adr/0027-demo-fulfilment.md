# ADR-0027: Simulate vendor shipment and cancellation

- **Number:** 0027
- **Status:** Accepted (owner, 2026-12-21)
- **Date:** 2026-12-21
- **Decision owner:** Project owner

## Context

ADR-0026 creates independent vendor orders in the isolated checkout simulator.
Production order transitions and provider refunds remain separate decisions.

## Problem

How can a vendor exercise fulfilment without affecting another store or moving money?

## Decision drivers

Preserve store isolation, prevent duplicate credits and make progress visible to customers.

## Considered alternatives

### A. Real carrier and refund integrations

Deferred because the demo uses synthetic data and simulated payments.

### B. Transactional simulation

Chosen to support full testing without contacting external services.

## Decision

Use only the ADR-0026 simulator. Recheck active membership and permissions in
the transaction. Owners, managers and fulfilment staff can start processing
an order awaiting fulfilment, then ship a processing order with a carrier
and tracking number. Owners and managers may cancel either pre-shipment
state with a reason. Shipped orders cannot be cancelled.

Record each transition and actor. Cancellation restores only that store's
consumed stock exactly once and records a simulated full refund of its goods
and shipping. Preserve the original group payment and all sibling orders.
Show the customer each store's progress, tracking or cancellation and refund.
No real carrier, payment, ledger or external messaging is involved.

## Positive consequences

A single purchase can demonstrate separate outcomes at different stores.

## Negative consequences

The simulation cannot validate real provider behaviour.

## Risks

Concurrent changes can race. Serialize on the vendor order and enforce unique effects.

## Testing implications

Exercise permissions, isolation, stale transitions, replay, stock and refund totals
on guarded MySQL and verify the new constraints separately on MariaDB.

## Migration implications

Add demo history and simulated refund records. Preserve existing orders.

## Related

ADR-0004, ADR-0011, ADR-0025, ADR-0026, FR-ORD and FR-SHP.

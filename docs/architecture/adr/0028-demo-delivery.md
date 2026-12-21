# ADR-0028: Confirm delivery per demo store order

- **Number:** 0028
- **Status:** Accepted (owner, 2026-12-21)
- **Date:** 2026-12-21
- **Decision owner:** Project owner

## Context

The isolated simulator tracks shipment per store under ADR-0027.

## Problem

How should a simulated shipment be acknowledged?

## Decision drivers

Preserve store isolation and record the first confirmation once.

## Considered alternatives

Manual confirmation alone leaves unattended shipments open. A scheduled
fallback implements the ten-day policy in FR-ORD-06.

## Decision

Only shipped store orders may become delivered. The verified buyer or the
store's active owner, manager or fulfilment staff may confirm. Automatically
confirm ten days after shipment if still shipped. Serialize on the store order,
record the actor and timestamp once, and show both sides the outcome.
Leave sibling orders, inventory, payments and payouts unchanged.

## Positive consequences

Customers and sellers see the same confirmation.

## Negative consequences

Automatic confirmation depends on the scheduler.

## Risks

Concurrent confirmations must preserve the first actor and time.

## Testing implications

Verify authorization, isolation, replay and the ten-day boundary.

## Migration implications

Keep existing shipments and add unique delivery records.

## Related

ADR-0026, ADR-0027 and FR-ORD-06. Production decisions remain separate.

# ADR-0030: Buyer cancellation before demo fulfilment

- **Number:** 0030
- **Status:** Accepted (owner, 2026-12-23)
- **Date:** 2026-12-23
- **Decision owner:** Project owner

## Context

ADR-0027 lets vendors cancel before shipment. FR-ORD-05 and P-8 give
buyers a shorter window that ends when the store starts processing.

## Problem

How can a buyer cancel one store's order without affecting another store
or racing a vendor who has started work?

## Decision drivers

Verify ownership, preserve the original payment and prevent duplicate credits.

## Considered alternatives

Cancelling the entire purchase would affect independent stores.
Using the vendor cutoff would let buyers cancel during processing.

## Decision

In the isolated simulator only, let the verified buyer cancel a paid
store order while it is awaiting fulfilment. Require a reason visible
to the store. Recheck the buyer, ownership and state in a transaction.
Serialize with vendor transitions on the same store order. Record the
actor and reason, restore that store's consumed stock once and simulate
one full refund of its goods and shipping using the purchase snapshot.
Leave sibling orders and the original group payment unchanged.

## Positive consequences

The buyer can correct a purchase before the store begins work.

## Negative consequences

A buyer viewing an old receipt may need to refresh after processing starts.

## Risks

Stale requests must never repeat inventory or refund effects.

## Testing implications

Cover buyer isolation, vendor actions in either order, replay, invalid
reasons, refund totals, stock restoration and sibling independence.

## Migration implications

Reuse the existing fulfilment events, inventory movements and simulated
refund records. No schema change is required.

## Related

ADR-0026, ADR-0027, ADR-0029, FR-ORD-05 and P-8.

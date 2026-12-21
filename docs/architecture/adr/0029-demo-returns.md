# ADR-0029: Line returns and simulated refunds in the isolated demo

- **Number:** 0029
- **Status:** Accepted (owner, 2026-12-21)
- **Date:** 2026-12-21
- **Decision owner:** Project owner

## Context

ADR-0027 covers cancellations before shipment. ADR-0028 records a delivery
time for each store. Buyers also need to return individual delivered items.

## Problem

How can the simulator demonstrate partial returns without moving real money?

## Decision drivers

Keep each store isolated. Prevent duplicate stock credits and excess refunds.

## Considered alternatives

A whole-store cancellation would restore items the buyer kept and refund
shipping. Real payment processing is outside the isolated demo.

## Decision

Allow the verified buyer to request a quantity and give a reason per line
through seven days after that store's delivery. Serialize changes on the
store order. Reserve requested quantities while pending or approved.
Apply the vendor decision and receipt permissions in the security model.
Allow approval or rejection with a rejection reason. On receipt record
received and resellable quantities. Restore only resellable units through
Inventory. Simulate a refund for received goods at the stored unit price,
capped by the remaining purchased quantity and store goods total.
Exclude shipping. Keep the delivery record and show both sides the result.
Keep staff escalation and real payment processing outside this decision.

## Positive consequences

Partial returns leave other lines and sibling stores intact.

## Negative consequences

Simulation provides no proof of settlement or physical receipt.

## Risks

Stale actions and retries must never credit money or inventory twice.

## Testing implications

Verify the deadline, tenant and role boundaries, quantities, rejection,
partial receipts, replay and database constraints on MySQL and MariaDB.

## Migration implications

Add demo return records linked to the store delivery. Preserve existing orders.

## Related

ADR-0026 through ADR-0028, security-model.md and the returns lifecycle.

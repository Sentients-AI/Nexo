# ADR-0026: Simulate checkout in the isolated demo

- **Number:** 0026
- **Status:** Accepted (owner, 2026-12-21)
- **Date:** 2026-12-19
- **Decision owner:** Project owner
- **Supersedes / relates to:** ADR-0004 and ADR-0025

---

## Context

The synthetic demo has persistent carts, saved addresses and stock. ADR-0004
requires one group payment and one order per vendor. ADR-0025 prohibits live
payments and outbound mail. ADR-0012, 0014, 0015 and 0017 remain proposed.

## Problem

How can customers test a full purchase without moving money or settling the
production payment architecture?

## Decision drivers

Preserve stock integrity, isolate customers and vendors, and make retries safe.

## Considered alternatives

### A. Stripe test mode

Defer external credentials, webhooks and 3-D Secure to the provider integration.

### B. Server-side simulator

Choose deterministic scenarios that work on the existing host without card data.

## Decision

Require an explicit switch and an isolated synthetic demo or guarded test
environment. Fail closed elsewhere. Label payments and receipts as simulated.
Never request card data, contact a payment network, post financial entries
or send external mail.

Require a verified customer at both route and use case before placement or
payment. Verify ownership of the cart, address and order. Quote integer MYR
sen per vendor using the saved address state. Seed flat demo rates of RM 8
for Peninsular Malaysia and RM 15 for East Malaysia, free from RM 100 of
goods per vendor before discounts. Show the breakdown and group total.
Identify any vendor missing a zone rate and block placement.

Lock and revalidate cart, address, prices and shipping. Return HTTP 409 on
a stale quote and require fresh review. In one transaction create a pending
group, vendor orders and item, address and shipping snapshots, reserve all
variants in stable order, record stock movements and convert the cart.
Enforce a unique checkout UUID per customer and return the original group
on replay. A shortage rolls back the whole group and identifies short lines.

After commit allow one active payment attempt per group. The customer can
select a test scenario. Only a verified, server-generated event bound to
the attempt, amount and currency can mark the group paid. Deduplicate event
IDs and lock state transitions. Success consumes reserved and on-hand units
once, advances vendor orders to awaiting fulfilment and issues a receipt.
Declines and outages allow retry during the hold. Terminal failure, expiry
or cancellation releases stock once. Ignore stale attempts and late success
after release. Persist customer-only order status independently of the browser.

Hold stock for 15 minutes. Schedule a sweep to extend a processing hold once
by up to 15 minutes and release expired holds. Enforce deadlines at payment.

## Positive consequences

Customers can test placement, retry and confirmation without credentials.

## Negative consequences

The simulator cannot certify Stripe, refunds, discounts, payouts or notifications.

## Risks

A stopped scheduler strands stock. Verify the sweep and monitor overdue holds.

## Testing implications

Test isolation, stale quotes, missing rates, last-unit races, duplicate placement,
expiry, retries, invalid events and movement reconciliation on guarded MySQL.
Check MariaDB constraints and transactions separately before deployment.

## Migration implications

Add demo shipping, order, reservation, movement and payment records. Preserve
existing carts and stock. Back up before migration and reconcile open holds
before rollback.

## Related

FR-CHK, FR-SHP, FR-INV and FR-PAY. This decision covers only the simulator
and leaves the production proposals and Stripe acceptance tests open.

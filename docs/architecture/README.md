# Architecture Documentation

This directory records Nexo's architectural boundaries, invariants and decisions.

## Contents

| Path | Purpose |
|---|---|
| [`system-overview.md`](system-overview.md) | Runtime components, code organisation, key flows |
| [`domain-context-map.md`](domain-context-map.md) | Modules (bounded contexts), owned data, relationships, glossary |
| [`dependency-rules.md`](dependency-rules.md) | Allowed and forbidden dependencies, enforced by arch tests |
| [`database-design.md`](database-design.md) | Initial database model, constraints and table ownership |
| [`INVARIANTS.md`](INVARIANTS.md) | Business invariants [INV-n], each with enforcement and proof. INV-1, INV-2, INV-13 and INV-19 are ratified (2026-11-24), each with its implementation status; the rest are draft |
| [`security-model.md`](security-model.md) | Roles, permission matrix, isolation and enforcement points |
| [`integration-contracts.md`](integration-contracts.md) | Browser ↔ Laravel, module ↔ module, and Nexo ↔ Stripe contracts |
| [`financial-model.md`](financial-model.md) | Ledger, commission, refunds, disputes, payouts, reconciliation, worked examples |
| [`lifecycles/`](lifecycles/) | Checkout and payment, inventory, orders/fulfilment/returns: state machines and failure-scenario matrices |
| [`vendor-domain-design.md`](vendor-domain-design.md) | Vendor entity: identity, lifecycle, storage and the Story #1 implementation |
| [`adr/`](adr/) | Architecture Decision Records |

## Architecture Decision Records

The template is [`adr/ADR-TEMPLATE.md`](adr/ADR-TEMPLATE.md) (ADR-0006). Proposed ADRs are not implemented until the owner accepts them.

| ADR | Decision | Status |
|---|---|---|
| [0001](adr/0001-adr-template-and-process.md) | ADR template and process | Accepted; template superseded by 0006 |
| [0002](adr/0002-vendor-is-a-tenant-record.md) | The seller as a tenant record | Superseded by 0005 (owner, 2026-11-22) |
| [0003](adr/0003-context-dependent-vendor-scoping.md) | Context-dependent vendor scoping | Accepted; refined by 0011 (one implementation interpretation on the status line, 2026-11-22: its tenant names read as `Vendor` / `vendor_id`) |
| [0004](adr/0004-order-group-and-per-vendor-orders.md) | One basket, one payment, one order per vendor | Accepted. **Superseded by 0012 on acceptance** |
| [0005](adr/0005-vendor-naming.md) | Use Vendor as the seller entity | Accepted (owner, 2026-11-22; supersedes 0002; one implementation interpretation on the status line: a module-owned `vendors` table) |
| [0006](adr/0006-adr-template-and-statuses.md) | One ADR template and status model | Accepted (brief) |
| [0007](adr/0007-product-positioning-currency-and-locales.md) | General marketplace; MYR; EN primary with AR/MS | Accepted (D-4, D-5) |
| [0008](adr/0008-repository-and-frontend-stack.md) | Vue 3 + Inertia + TS frontend | Accepted (D-1) |
| [0009](adr/0009-runtime-and-persistence-baseline.md) | Laravel 13 / PHP 8.5; MySQL 8.4 everywhere, including tests | Accepted (M6-D-02, M6-D-03, 2026-11-14), partially superseded by 0025 for demo and compatibility checks |
| [0010](adr/0010-modular-monolith-and-dependency-rules.md) | Modular monolith with enforced contracts | Accepted (M6-D-04, 2026-11-15; two implementation interpretations on the status line, 2026-11-21) |
| [0011](adr/0011-identity-roles-and-vendor-isolation.md) | Identity, roles and fail-closed vendor isolation | Accepted (owner, 2026-11-24; revised while Proposed the same day; not yet implemented); Decision 10 caller-precondition sentence superseded by 0024 |
| [0012](adr/0012-order-group-and-vendor-orders.md) | OrderGroup + VendorOrder state machines | Proposed |
| [0013](adr/0013-money-representation-and-allocation.md) | Money: integer minor units, deterministic allocation | Proposed |
| [0014](adr/0014-inventory-reservations.md) | Inventory: on-hand/reserved, TTL reservations, movement journal | Proposed |
| [0015](adr/0015-checkout-and-payment-orchestration.md) | Checkout saga, idempotency, webhook-driven payment | Proposed |
| [0016](adr/0016-financial-ledger-and-simulated-payouts.md) | Double-entry ledger; simulated payouts | Proposed (core approved as D-6; D-9/10/11 pending) |
| [0017](adr/0017-domain-events-and-transactional-outbox.md) | Transactional outbox and idempotent consumers | Proposed |
| [0018](adr/0018-backend-frontend-contracts.md) | PHP data objects → generated TS types | Proposed |
| [0019](adr/0019-search-behind-a-port.md) | Search port, MySQL first | Proposed (D-8) |
| [0020](adr/0020-platform-administration-in-filament.md) | Filament for staff; Vue for vendors and customers | Accepted (owner, 2026-11-04) |
| [0021](adr/0021-environments-demo-data-and-production-isolation.md) | Isolated environments; reproducible demo | Proposed |
| [0022](adr/0022-redis-valkey-test-platform.md) | Redis contracts proven on an ACL-restricted Valkey in CI | Accepted (owner, 2026-11-17; seven implementation interpretations on the status line, 2026-11-17 to 2026-11-20) |
| [0023](adr/0023-transactional-audit-record.md) | Append-only audit log, written in the change's transaction by explicit orchestrators | Accepted (owner, 2026-11-24; not yet implemented) |
| [0024](adr/0024-membership-lock-ownership-and-transaction-boundaries.md) | Membership lock ownership and transaction boundaries | Accepted (owner, 2026-11-26) |
| [0025](adr/0025-mariadb-demo.md) | Allow MariaDB 11.4 for the isolated demo | Accepted (owner, 2026-12-16) |
| [0026](adr/0026-demo-checkout.md) | Simulate checkout in the isolated demo | Accepted (owner, 2026-12-21) |
| [0027](adr/0027-demo-fulfilment.md) | Simulate vendor shipment and cancellation | Accepted (owner, 2026-12-21) |
| [0028](adr/0028-demo-delivery.md) | Confirm delivery per demo store order | Accepted (owner, 2026-12-21) |
| [0029](adr/0029-demo-returns.md) | Line returns and simulated refunds in the isolated demo | Accepted (owner, 2026-12-21) |
| [0030](adr/0030-demo-buyer-cancellation.md) | Buyer cancellation before demo fulfilment | Accepted (owner, 2026-12-23) |
| [0031](adr/0031-demo-vendor-shipping.md) | Vendor shipping settings in the isolated demo | Accepted (owner, 2026-12-27) |
| [0032](adr/0032-demo-vendor-stock.md) | Vendor stock adjustments and history in the isolated demo | Accepted (owner, 2026-12-27) |
| [0033](adr/0033-demo-low-stock.md) | Low-stock alerts in the demo vendor dashboard | Accepted (owner, 2026-12-30) |
| [0034](adr/0034-demo-verified-reviews.md) | Verified-purchase ratings and private review text in the demo | Proposed |

Engineering standards that do **not** shape a domain, data-isolation, money, runtime-dependency or deployment boundary live in [`../engineering/`](../engineering/), not in an ADR.

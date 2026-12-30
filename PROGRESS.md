# Nexo progress

Last reviewed against `origin/main` at `1bc2d45`.
Start here. Check later commits with `git log --oneline 1bc2d45..origin/main`.
Use [v1 scope and release criteria](docs/product/product-requirements.md) for
requirements and [accepted decisions](docs/architecture/README.md) for constraints.

## Handoff

- **On hold by owner request** — staff permissions, policies, routes and UI.
  Leave these untouched until the owner resumes them.
- **Branch work** — `codex/vite-8.3.7` passed CI and awaits integration.
- **Branch work** — `codex/vendor-low-stock` implements ADR-0033 with dashboard counts,
  per-SKU thresholds and a low-stock filter. Apply the additive migration at rollout.
  Local inventory, rollback, route and frontend checks passed.
- **Branch work** — `codex/admin-catalogue-preview` remains a separate fictional preview.
- **Dependency maintenance** — OpenSpout 5.20.2 addresses the latest reader advisories on this branch.
  The temporary Composer package override pins Filament Actions 5.12.5 and
  requires scripts enabled to apply the hash-checked exporter backport.
  Once Filament supports patched OpenSpout, remove the override, hook and
  `tools/patch-filament-exporter.php` together. Keep the row regression test.
- **Remaining fulfilment work** — shipping configuration and tracking timelines outside the isolated demo.

## Implemented on main

Checked items describe the working slice only. See below for remaining scope.

- [x] Vendor movement history filters deployed in all three locales (`1bc2d45`).
- [x] SKU search and stock availability filters deployed with dependency updates (`e851d53`).
- [x] Vendor stock — scoped adjustments and movement history deployed with ADR-0032 (`e350728`).
- [x] Vendor shipping — demo coverage, flat fees and free delivery thresholds
  deployed with Power Joins and Carbon security updates (`6abda18`).
- [x] Buyer cancellation before processing, including simulated shipping refunds,
  deployed with the OpenSpout fix (`c75d0d5`).
- [x] Platform — module boundaries, guarded MySQL tests, concurrency harness,
  Redis checks in CI, and transactional audit logging.
- [x] Frontend — design tokens, shared components and layouts, English, Malay
  and Arabic with right-to-left support.
- [x] Accounts — registration, verification, sign-in, password recovery,
  profile, address book, wishlist and followed stores.
- [x] Vendors — application submission, lifecycle, ownership, membership
  and vendor context. Vendors can view products and manage product photos.
  Each vendor has a dashboard and can search their own orders (`b1a71cd`).
- [x] Storefront — homepage, categories, product details and galleries,
  store pages and the public store directory (`3d3cdb1`).
- [x] Cart — persistent guest and customer carts, merge on sign-in,
  multi-store lines, quantity changes, removal and checkout review (`58c5a6f`).
- [x] Isolated demo — verified checkout, per-vendor shipping quotes, stock
  holds, simulated payment and stock settlement (`b0d7417`).
- [x] Customer orders — order history and expandable demo receipts (`b68b424`).
- [x] Demo fulfilment — per-store shipments and pre-shipment refunds with
  stock restoration and customer receipt updates (`eba06f2`).
- [x] Demo delivery — buyer or seller confirmation per shipment and a ten-day
  fallback (`5470e33`). The demo host runs `demo:expire` every five minutes.
- [x] Shipment timeline — buyers and vendors see store event times and the
  automatic confirmation deadline in Malaysian time (`d2d175d`).
- [x] Demo returns — seven-day requests, vendor decisions, partial receipts,
  resellable stock credits and simulated goods refunds deployed (`9de0c76`).
- [x] Vendor return queues — orders awaiting a decision or receipt, scoped
  by store and permission, oldest first (`8b33740`).
- [x] Customer return tracking — open and resolved return filters, expanded
  receipts and simulated refund totals across stores (`f07c1f6`).

ADR-0026 limits simulated checkout to the isolated demo and guarded tests.
It does not process cards, post ledger entries or send external mail.

## Remaining v1 work

- [ ] Complete vendor onboarding and review screens, team invitations,
  catalogue editing, variants, pricing, attributes and moderation.
- [ ] Finish inventory adjustments, movement history, low-stock alerts,
  reservation expiry and concurrency coverage beyond the demo.
- [ ] Finish shipping configuration, independent vendor fulfilment,
  tracking timelines and per-vendor cancellations.
- [ ] Complete non-demo checkout, inline registration, Stripe test-mode
  payment, 3-D Secure, webhooks and retry handling.
- [ ] Add non-demo line returns, partial refunds, arbitration and dispute holds.
- [ ] Implement double-entry accounting, commissions, balances, statements,
  weekly simulated payouts and reconciliation.
- [ ] Add coupons, automatic discounts, loyalty points and referrals.
- [ ] Add faceted search, verified reviews, vendor replies, moderation,
  followed-store activity and event notifications.
- [ ] Complete staff access and two-factor authentication when released
  from hold. Finish vendor and platform administration journeys.
- [ ] Prove all eight release criteria in the product requirements, including
  three-vendor checkout, isolated refunds, ledger reconciliation, MySQL
  concurrency, three-language coverage, WCAG 2.2 AA and a reproducible demo.

## How to update

Keep one row per outcome. Split partial work into a checked slice and an
open follow-up. For branch-only work, record the branch and validation here
under Handoff until integration is confirmed. Advance the reviewed commit
and log command together after reconciling changes on main.

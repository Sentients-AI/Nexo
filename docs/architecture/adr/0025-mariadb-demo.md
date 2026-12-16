# ADR-0025: Allow MariaDB 11.4 for the isolated demo

- **Number:** 0025
- **Status:** Accepted (owner, 2026-12-16)
- **Date:** 2026-12-16
- **Decision owner:** Project owner
- **Supersedes / relates to:** Partially supersedes [ADR-0009](0009-runtime-and-persistence-baseline.md) for the demo and its compatibility checks only.

---

## Context

The existing shared host offers PHP 8.5 and MariaDB 11.4. Creating another
database there isolates the schema but does not select a different engine.
The MySQL schema relies on exact string comparisons, generated keys, foreign
keys, JSON validation and case-sensitive ULID checks.

## Problem

Can we show the storefront on this host without changing the production baseline?

## Decision drivers

Reuse hosting capacity, protect existing sites and preserve database invariants.

## Considered alternatives

### A. Provision MySQL 8.4 elsewhere

This reduces dialect differences but requires another service and a working
network connection. Keep this fallback if the host fails compatibility checks.

### B. Make MariaDB the default

Rejected. A demo does not justify changing the production engine or replacing
the MySQL test evidence.

### C. Limit MariaDB to the demo

Chosen. Isolate the second dialect and verify it independently.

## Decision

Permit MariaDB 11.4 only for a synthetic-data demo and dedicated compatibility
checks. Keep PHP 8.5, MySQL 8.4 for development and production, and every
existing MySQL test and guard. Give the demo its own database, restricted
user, app key, storage, sessions, queue and cache. Disable live payments and
outbound mail. Never copy customer data, credentials or an existing site.

## Positive consequences

The demo can use the current hosting allocation without a second database service.

## Negative consequences

Schema and query changes now need evidence on two engines. Default text
ordering may differ, so demo ordering cannot certify production behaviour.

## Risks

A successful migration can still hide weaker checks. Reject release on any
constraint mismatch, unavailable host feature or unknown server version.

## Testing implications

Use a disposable, guarded nexo_testing database for the MariaDB checks.
Run fresh migrations and exercise raw invalid writes, generated uniqueness,
vendor boundaries and translated category reads. Keep the MySQL suites green.
Before publishing, verify the same revision on the target with synthetic
data, including authentication, vendor isolation and queue and cache operation.

## Migration implications

Start from an empty demo database. Do not convert existing tables. Keep the
demo offline until the checks pass. On failure, disable the demo and preserve
the failed schema for diagnosis. No change to production data or routing.

## Related

- [ADR-0006](0006-adr-template-and-statuses.md) governs acceptance.
- [ADR-0009](0009-runtime-and-persistence-baseline.md) defines the runtime baseline.

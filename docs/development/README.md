# Development Documentation

Practical guidance for developing Nexo locally.

See the [execution roadmap](execution-roadmap.md) for delivery sequencing and evidence.

## Getting started

New-contributor setup — prerequisites, install, database, running the checks —
is in the repository [`README.md`](../../README.md). Start there.

## Where things are documented

| Topic | Location |
|-------|----------|
| Local setup, install, database | [`README.md`](../../README.md) |
| Formatting, static analysis, the pre-integration check | [`../engineering/code-quality.md`](../engineering/code-quality.md) |
| Testing conventions | [`../engineering/testing.md`](../engineering/testing.md) |
| Migration & schema conventions | [`../engineering/database.md`](../engineering/database.md) |
| Code structure & abstraction rules | [`../engineering/architecture-guidelines.md`](../engineering/architecture-guidelines.md) |
| Branching, commits & integration | [`../engineering/git-workflow.md`](../engineering/git-workflow.md) |

## Domain naming note

Nexo uses **Vendor** in code, schema and UI (`vendors`, `vendor_id`), per
[ADR-0005](../architecture/adr/0005-vendor-naming.md) (accepted 2026-11-22). ADR-0002's
`tenant` naming is superseded by ADR-0005.

# Catalogue category storage

This change starts FR-CAT-01 with a platform-wide tree owned by Catalogue. It introduces no admin routes, policy, new staff grants, storefront queries, or category writers.

- Each category has a public ULID, globally unique slug, English, Arabic and Malay names, visibility flag and sibling position. New rows default to inactive.
- The database generates the materialised path from public ULIDs. The numeric primary key remains internal. A composite foreign key binds the recorded path prefix to the actual parent. Each edge adds exactly one segment and the database enforces a maximum of three levels.
- A parent with children cannot be deleted or have its identity or path changed in place. A future move operation, if approved, must preserve the whole subtree. The present change exposes no move or delete operation.
- Commission rules stay with Finance. Product associations and their restrictive foreign key belong with product storage. Neither is part of this change.

The staff-facing permission remains on hold. ADR-0011 Decision 4 requires ratifying the first role mapping that uses the permission. The draft security matrix proposes Admin and Operations for `platform.catalogue.manage`. Future delivery needs a policy at the Filament boundary, an Application-layer permission recheck and denied-access tests for guests, customers, vendors, and disallowed staff roles.

# Nexo

Nexo is a multi-vendor marketplace where shoppers can browse independent
stores and add products from several vendors to one cart. Prices are in
Malaysian ringgit (MYR). The storefront supports English (`/`), Malay
(`/ms`) and Arabic (`/ar`) with right-to-left layouts.

**Development status** — Shoppers can review checkout locally. Placing an
order and simulating payment require the isolated demo or guarded tests.
Stripe test-mode payments, commissions and double-entry accounting are
[planned for v1](docs/product/product-requirements.md).

## Explore the app

| Area | What you can do |
|---|---|
| Storefront | Browse categories at `/categories`, find vendors at `/stores` and open product galleries. |
| Account | Register at `/register`, verify your email, manage addresses, save products to `/wishlist` and revisit followed stores at `/following`. |
| Cart | Change quantities or remove items at `/cart`, then review the cart at `/checkout`. Signing in merges a guest cart with the customer’s saved cart. |
| Vendor dashboard | With vendor access, visit `/vendor/products` to manage photos or `/vendor/orders` to search your store’s orders. |

### Isolated demo

At checkout, a verified customer gets a shipping quote for each vendor.
The demo holds stock and simulates payment. Each store can ship independently
or refund before shipment. Customers can view receipts at `/orders`, confirm
delivery and request a return within seven days of delivery. Vendors can
review requests, record partial receipts and credit resellable stock.

The demo uses synthetic data and MariaDB 11.4. It never charges cards or posts
ledger entries. See the [demo database decision](docs/architecture/adr/0025-mariadb-demo.md),
[checkout rules](docs/architecture/adr/0026-demo-checkout.md) and
[return rules](docs/architecture/adr/0029-demo-returns.md).

See [project progress](PROGRESS.md) for remaining v1 work and the
[architecture index](docs/architecture/README.md) for module boundaries
and accepted decisions.

## Stack

| | |
|--|--|
| Language  | PHP 8.5, TypeScript (strict) |
| Framework | Laravel 13, Inertia 3, Vue 3 |
| Styling | Tailwind CSS 4 over design tokens (`resources/css/tokens.css`) |
| Build | Vite 8 |
| Database  | MySQL 8.4 for development and tests (ADR-0009), MariaDB 11.4 for the isolated demo and compatibility checks (ADR-0025) |
| Tests     | Pest 5 (PHP), Vitest + Vue Test Utils + axe-core (frontend) |
| Formatting | Laravel Pint |
| Static analysis | PHPStan + Larastan (level 6), `vue-tsc` |
| CI | GitHub Actions: `PHP 8.5 / Laravel 13` and `Node 24 / Vue 3` |

## Prerequisites

- PHP **8.5** with the standard Laravel extensions (`mbstring`, `pdo`,
  `pdo_mysql`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`,
  `bcmath`, `fileinfo`)
- [Composer](https://getcomposer.org/) 2
- MySQL 8.4, for the development database `nexo` and the test database `nexo_testing`
- Node.js **24** (`^24.15`, see `.nvmrc`) and npm. `engine-strict` is on, so
  `npm ci` fails on any other Node version.

## Setup

```sh
git clone https://github.com/Sentients-AI/Nexo.git
cd Nexo

composer install

cp .env.example .env
php artisan key:generate
```

### Database

Create the database referenced by `.env` (`nexo` by default), set
`DB_USERNAME` / `DB_PASSWORD` to your local credentials, then:

```sh
php artisan migrate
```

The test suite never uses this database. It runs against `nexo_testing`
(see `phpunit.xml`), which you create once:

```sh
mysql -uroot -h127.0.0.1 -e "CREATE DATABASE nexo_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci"
```

A guard refuses to run tests against any other database, host or
environment, and against a cached configuration. See
[`docs/engineering/testing.md`](docs/engineering/testing.md#database).

### Front-end assets

```sh
npm ci
npm run build
```

### Run locally

```sh
php artisan serve
```

Open the URL printed by Artisan. A fresh migration creates the schema
without sample stores or products. The default seeder creates a test user
only. Keep the demo seeders out of the local MySQL setup.

For frontend development, run `npm run dev` in a second terminal.

## Running the quality gate

Run these checks in order before integration. The PHP feature tests render
`@vite` and need the built assets. Both required CI jobs must pass on the
exact commit going to `main`.

```sh
npm ci
npm run build
composer check          # validate, audit, Pint, PHPStan, Pest
npm run typecheck       # vue-tsc
npm test                # Vitest: components, axe, translations, F1 and F4 rules
npm audit --omit=dev    # production npm dependencies
```

Individually:

```sh
composer lint          # Laravel Pint — format in place
composer test:lint     # Pint — check only
composer analyse       # PHPStan + Larastan
composer test          # Pest
```

## Local-only pages

With `APP_ENV=local`, a development bar at the top of every page links to:

| Page | URL |
|---|---|
| Design tokens | `/dev/tokens` |
| Component gallery (en / ms / ar) | `/dev/components` |
| Checkout layout preview | `/dev/layouts/checkout` (also `/ms/…`, `/ar/…`) |
| Vendor layout preview | `/dev/layouts/vendor` (also `/ms/…`, `/ar/…`) |

These routes are not registered in any other environment and return 404 there.

## Documentation

| | |
|--|--|
| Product requirements, journeys, scope | [`docs/product/`](docs/product/) |
| Screens per journey, and what each waits for | [`docs/product/screen-inventory.md`](docs/product/screen-inventory.md) |
| Architecture, invariants, ADRs | [`docs/architecture/`](docs/architecture/) |
| Engineering standards & process | [`docs/engineering/`](docs/engineering/) |
| Local development guidance | [`docs/development/`](docs/development/) |
| Full documentation index | [`docs/README.md`](docs/README.md) |

Key engineering docs:

- [Testing conventions](docs/engineering/testing.md)
- [Code quality & tooling](docs/engineering/code-quality.md) — also covers design tokens, i18n, the component kit, layouts and error pages
- [Git workflow](docs/engineering/git-workflow.md)
- [Issue workflow](docs/engineering/issue-workflow.md)
- [Definition of Done](docs/engineering/definition-of-done.md)
- [Architecture guidelines](docs/engineering/architecture-guidelines.md)
- [Dependency rules](docs/architecture/dependency-rules.md)
- [Database conventions](docs/engineering/database.md)
- [Error handling & logging](docs/engineering/error-handling.md)
- [Security baseline](docs/engineering/security.md) — also covers security headers and the CSP

## Contributing

Nexo has one maintainer and a short-lived-branch workflow; pull requests are
optional. `main` is protected with no bypass: it accepts only a fast-forward to
a commit that passed both required CI checks, made with the owner's explicit
authorisation. See [`CONTRIBUTING.md`](CONTRIBUTING.md) and
[`docs/engineering/git-workflow.md`](docs/engineering/git-workflow.md).

## Domain naming note

The product calls a seller a **vendor**. [ADR-0005](docs/architecture/adr/0005-vendor-naming.md)
(accepted) uses `Vendor` for the marketplace domain, persisted in the Vendors
module's `vendors` table, and code and docs follow it. It supersedes
[ADR-0002](docs/architecture/adr/0002-vendor-is-a-tenant-record.md), which
borrowed `tenant` from Laravel's multi-tenancy tooling.

## Security

This repository is public. Never commit secrets. Report vulnerabilities
privately — see [`SECURITY.md`](SECURITY.md).

## License

MIT — see [`LICENSE`](LICENSE).

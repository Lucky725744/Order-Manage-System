# Order Management System API

Laravel API for order, customer, product, inventory, user, role, notification, and audit workflows. MySQL is the default runtime database. The frontend is in `../osm-frontend`.

## Local setup

1. Install PHP dependencies with `composer install`.
2. Copy `.env.example` to `.env`, create a MySQL database and user, then set `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`.
3. Set a local-only `SEED_ADMIN_PASSWORD`; the seeders intentionally have no shared default credential.
4. Run `php artisan key:generate`, `php artisan migrate --seed`, then `php artisan serve`.
5. Run `php artisan queue:work` for queued database notifications. Configure the scheduler/worker under a process manager in production.

The seeded admin address defaults to `admin@example.test`. Seeded role accounts use the configured seed password. Do not use seeded credentials in a deployed environment.

## Architecture

API routes apply Sanctum authentication and permission middleware. Form Requests validate order writes and list query parameters; API Resources serialize order, customer, product, and user records. `OrderService` owns transactional order workflows, `InventoryService` reconciles stock, and `IdentifierSequenceService` allocates unique identifiers under row locks. Order activity notifications use the database channel and are queued after commit.

## Inventory and pricing

Creating an order immediately deducts its item quantities from available product stock and records reservation movements, including for draft orders. Editing a draft or pending order reconciles the prior reservation against its new lines. Cancellation releases the reservation and adds stock back. Completed orders keep the deduction as a fulfilled sale. These rules currently model available stock directly; there is no separate on-hand/reserved ledger.

The API recalculates subtotal from database product prices, rejects discounts above subtotal, applies the submitted or configured tax rate to the discounted subtotal, and persists the computed totals. Frontend totals are previews only. Product stock is stored to three decimal places.

## API and tests

The bearer-token API contract is documented in [openapi.yaml](openapi.yaml). Tests use an in-memory SQLite database for fast workflow checks; production and development configuration use MySQL.

```sh
php artisan test
```

## Assessment seed data

`php artisan migrate --seed` creates the access-control catalog, sample role users, at least 100 customers, 50 products, and 500 orders with line items, status history, and notes. Set `SEED_ADMIN_PASSWORD` before seeding. Seeders add data to reach target counts and can be rerun safely.

## Trade-offs and AI usage

The implementation favors Laravel transactions, row locks, indexed relational filters, and ordinary paginated CRUD lists. Order activity uses cursor pagination. Search currently uses SQL `LIKE`, which is portable but is not an indexed full-text search; a dedicated search index is a future option for substantially larger catalogs. AI tools assisted with implementation and documentation drafting; code and behavior were reviewed and adjusted in the repository, and the automated suite should be run before submission.

# Technical Notes

## Runtime and boundaries

The API is a Laravel application backed by MySQL. Sanctum bearer tokens protect JSON routes. Role permissions are checked by backend middleware; route guards and permission-aware UI provide the matching client experience. Controllers coordinate HTTP details, Form Requests validate inputs, Resources shape responses, and services own inventory-sensitive workflows.

## Consistency and scale choices

Order creation, edits, cancellation, status history, inventory movements, audit writes, and notifications are coordinated around database transactions. Products are locked in stable ID order while reservations are reconciled. Identifier counters use a dedicated table and row locks. List endpoints apply filters and pagination in SQL, and order activity combines audit, note, and status-history streams with a cursor.

The current catalog search uses `LIKE`; leading-wildcard matching may scan rows at larger scale. MySQL full-text indexes or an external search service can replace it if measured query volume warrants the added operational cost. The demo inventory model deducts available stock at draft creation and releases it on cancellation; a production warehouse may need explicit on-hand, reserved, and fulfilled ledgers.

## Validation and pricing

Order writes validate product IDs, quantities, priority, assignment, dates, discounts, and tax rate. The backend obtains unit prices from current product records and recomputes totals. Quantities use three decimal places and monetary amounts use integer-cent intermediate calculations. API validation failures return `success: false`, a readable message, and field-level errors.

## Verification and delivery

Backend tests use SQLite in memory; production configuration targets MySQL. Run migrations and tests against MySQL before deployment to catch driver-specific differences. API schema is in `openapi.yaml`; setup and seed instructions are in `README.md`.

## Known trade-offs

Seed users share the locally configured `SEED_ADMIN_PASSWORD` so the sample data remains easy to access; use an isolated local database and never reuse that password. Database queue workers are required for asynchronous notification delivery. The frontend stores Sanctum personal access tokens in browser storage, so a production deployment with a same-site session/BFF should be considered where the threat model requires it.

AI tools assisted with implementation and drafting. The resulting code and notes were reviewed against the application structure; reviewers should still run the documented tests and inspect deployment-specific settings.

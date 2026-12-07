<<<<<<< HEAD
<<<<<<< HEAD
# Order Management System

Business Thrust Order Management System (OMS) built with a Laravel 12 JSON API and a Vue 3 single-page application. The API uses MySQL, Laravel Sanctum, and permission middleware. The frontend uses Vue Router, Pinia, PrimeVue, and Tailwind CSS.

## Repository layout

| Path | Purpose |
| --- | --- |
| `osm-api/` | Laravel API, migrations, seeders, feature tests, and OpenAPI definition |
| `osm-frontend/` | Vue 3 application and frontend tests |
| `osm-api/openapi.yaml` | API schema documentation |
| `osm-api/Technical-Notes.md` | Implementation notes and design trade-offs |

## Requirements

- PHP 8.2 or later with Composer
- MySQL 8 or compatible MySQL server
- Node.js 22.18 or later (or 24.12 or later) and npm
- A browser with JavaScript enabled

## Local setup

### 1. Configure and start the API

```bash
cd osm-api
composer install
cp .env.example .env
```

Edit `osm-api/.env` and set the MySQL database name, username, and password. Create that database in MySQL first. The sample seed password is `Lucky@1234`; override `SEED_ADMIN_PASSWORD` if you want a different local password. Do not use demo credentials in a deployed environment.

```bash
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

The API is available at `http://localhost:8000/api`. In another terminal, start the database queue worker so queued notifications can be processed:

```bash
cd osm-api
php artisan queue:work
```

The seed data includes users for the available roles, at least 100 customers, at least 50 products, and 500 orders with related items, status history, notes, and audit records.

### Seeded role login credentials

Use these accounts to sign in at the frontend login page.

| Role | Email | Password |
| --- | --- | --- |
| Admin | `admin@example.test` by default; configurable with `SEED_ADMIN_EMAIL` | `Lucky@1234` by default |
| Manager | `manager@oms.local` | `Lucky@1234` by default |
| Staff | `staff@oms.local` | `Lucky@1234` by default |

Set `SEED_ADMIN_PASSWORD` in `osm-api/.env` to override the password. The seeder uses `firstOrCreate`, so rerunning it does not change passwords for accounts that already exist; use the password set when those accounts were first created. These credentials are for local development only.

### 2. Start the frontend

```bash
cd osm-frontend
npm install
cp .env.example .env.local
npm run dev
```

The frontend environment variable `VITE_API_BASE_URL` should point to the API, normally `http://localhost:8000/api`. Vite prints the local frontend URL when it starts.

### Environment configuration

The tracked examples are `osm-api/.env.example` and `osm-frontend/.env.example`. The API example is configured for MySQL and SMTP. Set `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_SCHEME`, and `MAIL_FROM_ADDRESS` in `osm-api/.env` to the values from your mail provider, and set `FRONTEND_URL` to the frontend's public base URL. The example SMTP host (`127.0.0.1:2525`) is suitable for a local mail catcher; it will not deliver public email unless a mail service is listening there. Keep real credentials, application keys, and tokens in local environment files or a secret manager; never commit them.

## Authentication and authorization

Sign in with `POST /api/login`. The API uses Sanctum authentication for protected routes. The frontend stores authentication state and protects routes, while API permission middleware independently enforces access. Permission names in the route table below describe the backend ability required. User role assignments determine those abilities; a hidden frontend button is not an authorization boundary.

## API conventions

- Base URL: `http://localhost:8000/api`
- Send and receive JSON. Protected endpoints require the Sanctum-authenticated session/token used by the application.
- List endpoints return paginated results. Most list filters accept `per_page`; limits are enforced by the API.
- Validation failures use HTTP 422; unauthenticated requests use 401; authenticated users lacking permission receive 403; missing records receive 404.
- Use `osm-api/openapi.yaml` as the detailed machine-readable API reference. This README summarizes the routes currently registered in `osm-api/routes/api.php`.

### Authentication, dashboard, and notifications

| Method | Endpoint | Permission | Purpose |
| --- | --- | --- | --- |
| POST | `/login` | Public, throttled | Create an authenticated session/token. Body: `email`, `password`, optional `device_name`. |
| POST | `/logout` | Authenticated | Revoke the current authentication session/token. |
| GET | `/me` | Authenticated | Return the current user and authorization state. |
| GET | `/meta/options` | Authenticated | Fetch shared option lists used by the UI. |
| GET | `/dashboard` | `can-view-orders` | Read dashboard metrics. |
| GET | `/notifications` | Authenticated | List the current user's notifications. |
| PATCH | `/notifications/read-all` | Authenticated | Mark all current user's notifications read. |
| PATCH | `/notifications/{notification}/read` | Authenticated | Mark one notification read. |

### Customers

| Method | Endpoint | Permission | Purpose |
| --- | --- | --- | --- |
| GET | `/customers` | `can-view-orders` | Search and paginate customers. Supports `search`, `is_active`, `sort_by` (`customer_number`, `name`, `created_at`), `sort_dir` (`asc`, `desc`), and `per_page` (up to 100). |
| POST | `/customers` | `can-manage-customers` | Create a customer. Customer number is generated by the API. |
| GET | `/customers/{customer}` | `can-view-orders` | Read customer details and related order metrics. |
| PUT, PATCH | `/customers/{customer}` | `can-manage-customers` | Update customer fields. |
| DELETE | `/customers/{customer}` | `can-manage-customers` | Delete a customer where business constraints allow. |

### Products and inventory

| Method | Endpoint | Permission | Purpose |
| --- | --- | --- | --- |
| GET | `/products` | `can-view-orders` | Search and paginate products. Supports `search`, `is_active`, `stock_status` (`low_stock`, `in_stock`), `sort_by` (`sku`, `name`, `unit_price`, `stock_quantity`), `sort_dir`, and `per_page` (up to 100). |
| POST | `/products` | `can-manage-products` | Create a product. SKU is generated by the API. |
| GET | `/products/{product}` | `can-view-orders` | Read product details. |
| PUT, PATCH | `/products/{product}` | `can-manage-products` | Update product fields. |
| DELETE | `/products/{product}` | `can-manage-products` | Delete a product where order history constraints allow. |
| GET | `/products/{product}/inventory-movements` | `can-manage-products` | List inventory movement history. |
| POST | `/products/{product}/inventory-adjustments` | `can-adjust-inventory` | Apply a manual stock adjustment. Body: integer `quantity_delta` and a `reason`. |

Stock and order quantities are whole numbers. Order creation reserves stock, edits reconcile the reservation, and cancellation releases reserved stock. Order prices and totals are calculated and validated by the API from product prices and order discount/tax inputs; frontend totals are only a preview. Inventory changes and order writes run transactionally to avoid partial updates.

### Orders

| Method | Endpoint | Permission | Purpose |
| --- | --- | --- | --- |
| GET | `/orders` | `can-view-orders` | Search, filter, sort, and paginate orders. See query parameters below. |
| GET | `/orders/statuses` | `can-view-orders` | Return available order statuses. |
| GET | `/orders/assignees` | `can-view-orders` | Search and paginate eligible employee accounts. Supports `search`, `page`, and `per_page` (up to 50). |
| POST | `/orders` | `can-create-orders` | Create an order and its items. |
| GET | `/orders/{order}` | `can-view-orders` | Read order details. |
| PUT, PATCH | `/orders/{order}` | `can-update-orders` | Update order details and optionally replace items. |
| DELETE | `/orders/{order}` | `can-delete-orders` | Delete an order where lifecycle rules allow. |
| POST | `/orders/{order}/status` | `can-change-order-status` | Change lifecycle status. Body: `status`, optional `remarks`. Invalid transitions are rejected. |
| POST | `/orders/{order}/assign` | `can-assign-orders` | Assign an employee. Body: `assigned_to` (user ID or `null` to unassign). |
| GET | `/orders/{order}/notes` | `can-view-orders` | Cursor-paginated notes. |
| POST | `/orders/{order}/notes` | `can-add-order-notes` | Add an order note. Body: `body`. |
| GET | `/orders/{order}/activity` | `can-view-orders` | Cursor-paginated combined activity, status history, and audit events. Supports `cursor` and `per_page` (up to 100). |

Order list query parameters include:

- `search`: order number, customer, product, or assigned employee text search
- `status`, `priority`, `customer_id`, `assigned_to`, `date_from`, and `date_to`
- `sort_by`: `created_at`, `order_date`, `total_amount`, `status`, `priority`, or `customer_id`; defaults to newest created first
- `sort_dir`: `asc` or `desc`; `per_page` controls page size (maximum 100)

Order creation accepts `customer_id`, `order_date`, `items` (each with `product_id` and positive integer `quantity`), and optional assignment, priority, discount, tax rate, and notes. The order date must be today or a future date. Updating can supply the same editable fields and optionally a replacement `items` array. The server validates permissions, lifecycle rules, product availability, stock, and all monetary calculations.

Supported lifecycle statuses are Draft, Pending, Confirmed, Processing, Ready, Completed, and Cancelled. Each successful status transition records the previous and new status, actor, time, and remarks. Order audit events and notes are shown in the activity feed.

### Users, roles, permissions, and audit logs

All of these endpoints require authentication as well as the listed permission.

| Methods and endpoints | Permission | Purpose |
| --- | --- | --- |
| GET, POST `/users`; GET, PUT, PATCH, DELETE `/users/{user}` | `can-manage-users` | Manage user accounts. |
| GET, POST `/roles`; GET, PUT, PATCH, DELETE `/roles/{role}` | `can-manage-roles` | Manage roles. |
| GET, POST `/permissions`; GET, PUT, PATCH, DELETE `/permissions/{permission}` | `can-manage-permissions` | Manage permissions. |
| GET `/audit-logs`; GET `/audit-logs/{auditLog}` | `can-view-audit-logs` | Search and inspect audit records. |

## Data, pricing, and background work

- Order item quantities and product stock are integers.
- The API calculates subtotal, discount, tax, and grand total. Never use client-supplied totals as authoritative values.
- Inventory reservation/release behavior is described above; inventory movements provide a trace of stock changes.
- Order assignment and status activity notifications use both Laravel's database channel and email. In-app notifications appear in the authenticated user's notification list; email is sent to the notified user's account address and includes a link to the order. Configure SMTP as described above to deliver real email. Notifications are queued after the database transaction commits, so run a queue worker in local development and production.
- Generated identifiers use a database-backed sequence so concurrent requests do not depend on scanning and incrementing the latest text identifier.

## Tests and build checks

Backend tests use PHPUnit and the test environment configured in `osm-api/phpunit.xml`:

```bash
cd osm-api
php artisan test
```

Frontend unit tests use Vitest:

```bash
cd osm-frontend
npm run test:unit -- --run
```

Build the frontend for deployment with:

```bash
cd osm-frontend
npm run build
```

## Submission documentation

- `osm-api/openapi.yaml` documents the API schema.
- `osm-api/Technical-Notes.md` records technical decisions and trade-offs.
- `osm-api/README.md` and `osm-frontend/README.md` contain component-specific notes.

AI tools may be used to assist development, but generated changes should be reviewed and validated by the project author. The implementation trade-offs and behavior relevant to running the system are summarized in this README and the Technical Notes document.
=======
=======
>>>>>>> origin/features/UAT-Environment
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
<<<<<<< HEAD
>>>>>>> d01a069 (Updated:root)
=======
>>>>>>> origin/features/UAT-Environment

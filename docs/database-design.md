# Order Management System database design

This document translates the supplied **Technical Assessment** into a first-pass relational design for the Laravel/MySQL application. The assessment is the source for the business requirements; the table structure and implementation choices below are the proposed design for this repository.

## Design decisions

- Use InnoDB, `BIGINT UNSIGNED` primary keys, `utf8mb4`, UTC timestamps, and Laravel's conventional table/foreign-key naming.
- Store money as `DECIMAL(12,2)` and quantities as `DECIMAL(12,3)`; never use floating point for prices or totals. Store ISO 4217 currency code on each order so historical orders retain their currency.
- Soft-delete mutable business records. Retain order items and history for auditability; deletion of an order is a soft delete.
- Every OMS-owned table carries `created_by`, `updated_by`, and `deleted_by` nullable foreign keys to `users.id`, in addition to `created_at` and `updated_at`. Mutable business records also use `deleted_at` for soft deletes. For append-only history/ledger rows, `updated_by` and `deleted_by` remain null by design and the application prevents mutation. Framework-owned Laravel tables (sessions, password reset tokens, and notifications) keep their framework schema. On user deletion, set actor references to null so retained business records survive. Set `deleted_by` only when soft deleting; clear it if the record is restored.
- `audit_logs` is append-only and records who did what and the old/new values. Its `actor_id` is nullable and set null if that user is removed. It is separate from the actor columns, which give a quick view of the latest record-level changes.
- Use role/permission join tables rather than a fixed role enum, so permissions can evolve. The initial seeded roles are Admin, Manager, and Staff.
- Use explicit status history, activity notes, and inventory movement records. Do not infer these histories from the current state.

## Tables

`PK` denotes primary key; `FK` denotes foreign key. All tables below use `id BIGINT UNSIGNED PK` unless noted. Fields are listed beyond the shared audit/timestamp fields described above.

| Table | Fields | Purpose and relationships |
|---|---|---|
| `users` | `name`, `email` (unique), `password`, `email_verified_at`, `remember_token`, `is_active` | Authenticated employees; referenced by assignments, notes, histories, and audit actors. Existing Laravel password-reset and session tables remain. |
| `roles` | `name` (unique), `slug` (unique), `description` | Admin, Manager, Staff, and future roles. Auditable/soft-deletable. |
| `permissions` | `name`, `slug` (unique), `description` | Atomic actions such as `orders.assign` and `users.manage`. Auditable/soft-deletable. |
| `role_user` | `role_id FK`, `user_id FK`; unique (`role_id`, `user_id`) | Many-to-many user-role mapping; carries shared audit fields. Keep revocation audit in `audit_logs`; cascade pivot rows only for hard deletion. |
| `permission_role` | `permission_id FK`, `role_id FK`; unique (`permission_id`, `role_id`) | Many-to-many role-permission mapping; carries shared audit fields. |
| `customers` | `customer_number` (unique), `name`, `email`, `phone`, `company_name`, `billing_address` (JSON), `shipping_address` (JSON), `is_active` | Customer profile. Orders reference a customer; addresses are snapshots on the order as well, to preserve the placed-order details. Auditable/soft-deletable. |
| `products` | `sku` (unique), `name`, `description`, `unit_price DECIMAL(12,2)`, `currency CHAR(3)`, `stock_quantity DECIMAL(12,3)`, `is_active` | Sellable catalogue and current on-hand stock. Auditable/soft-deletable. Stock changes must be accompanied by inventory movements in the same transaction. |
| `orders` | `order_number` (unique), `customer_id FK`, `assigned_to FK users nullable`, `created_by` actor, `order_date`, `status`, `priority`, `currency CHAR(3)`, `subtotal`, `discount_amount`, `tax_amount`, `total_amount`, `customer_snapshot JSON`, `notes` (optional initial note) | Order header and current lifecycle state. Status values: `draft`, `pending`, `confirmed`, `processing`, `ready`, `completed`, `cancelled`. Priority: `low`, `normal`, `high`, `urgent`. Totals are calculated server-side and saved as a snapshot. Auditable/soft-deletable. |
| `order_items` | `order_id FK`, `product_id FK`, `product_name` snapshot, `sku` snapshot, `quantity DECIMAL(12,3)`, `unit_price`, `discount_amount`, `tax_rate DECIMAL(7,4)`, `tax_amount`, `line_total` | Order lines preserve price/product details at purchase time even if the catalogue later changes. Index (`order_id`, `id`); product reference restricts physical deletion. Auditable/soft-deletable, though normal order deletion should not delete line history. |
| `order_status_histories` | `order_id FK`, `from_status` nullable, `to_status`, `changed_by FK users nullable`, `remarks` | Immutable lifecycle transitions and who/when/why. Shared actor/timestamp columns are present; `updated_by`/`deleted_by` remain null. Index (`order_id`, `created_at`). |
| `order_notes` | `order_id FK`, `user_id FK nullable`, `body` | User/system notes shown on the order timeline. Auditable; soft deletion may hide a note while retaining actor/timestamps. Index (`order_id`, `created_at`). |
| `inventory_movements` | `product_id FK`, `order_id FK nullable`, `movement_type`, `quantity_delta DECIMAL(12,3)`, `quantity_after DECIMAL(12,3)`, `reason` | Append-only stock ledger (`reservation`, `release`, `adjustment`, `fulfillment`). Shared actor/timestamp columns identify the creator; `updated_by`/`deleted_by` remain null. Add a row and update product stock atomically. Index (`product_id`, `created_at`) and (`order_id`). |
| `audit_logs` | `actor_id FK users nullable`, `subject_type`, `subject_id`, `action`, `old_values JSON nullable`, `new_values JSON nullable`, `ip_address`, `user_agent` | Append-only cross-entity audit trail for order/customer/product changes, status/assignment changes, and administrative actions. Shared actor/timestamp columns identify the audit-entry creator; `updated_by`/`deleted_by` remain null. Index (`subject_type`, `subject_id`, `created_at`), (`actor_id`, `created_at`), and (`action`, `created_at`). Polymorphic subject avoids a foreign key to multiple entity tables; actor is a real FK. |
| `notifications` | Laravel-compatible table: `id UUID`, `type`, `notifiable_type`, `notifiable_id`, `data`, `read_at` | In-app user notifications; polymorphic recipient, indexed by recipient and read state. Includes the shared actor fields to meet the OMS audit convention. |

### Shared record audit fields

Add the following to every OMS-owned table, including mapping and append-only tables:

| Column | Type | Meaning |
|---|---|---|
| `created_by` | nullable `BIGINT UNSIGNED`, FK → `users.id` | User who created the record. |
| `updated_by` | nullable `BIGINT UNSIGNED`, FK → `users.id` | Most recent user who changed the record. |
| `deleted_by` | nullable `BIGINT UNSIGNED`, FK → `users.id` | User who soft-deleted the record; null otherwise. |
| `created_at`, `updated_at` | nullable timestamps | Laravel timestamps. Append-only records never update `updated_at`. |
| `deleted_at` | nullable timestamp | Soft-delete marker on mutable tables; omitted on append-only tables and mapping tables (their removals are tracked in `audit_logs`). |

For records created by seeders/system jobs, actor fields can be null or point to a dedicated system user; never fabricate an end-user actor. Set actor fields in application services from the authenticated user, not from request payload fields. The implementation is split into ordered, table-focused migrations in `osm-api/database/migrations/`; `App\Database\Migrations\AddsAuditActorColumns` provides the shared actor-column definition.

Append-only tables (`order_status_histories`, `inventory_movements`, `audit_logs`) retain their original actor and creation timestamp and are not soft-deleted. Their actor reference is nullable to preserve history if a user account is removed.

## Relationships

```text
users *---* roles *---* permissions
customers 1---* orders 1---* order_items *---1 products
users 1---* orders (assigned_to)
orders 1---* order_status_histories
orders 1---* order_notes
products 1---* inventory_movements
orders 0---* inventory_movements
users 1---* audit_logs (actor); audit_logs polymorphically identify the subject
users 1---* notifications (Laravel polymorphic recipient)
```

## Indexes and constraints

- Unique: `users.email`, `roles.slug`, `permissions.slug`, `customers.customer_number`, `products.sku`, and `orders.order_number`.
- Orders: (`status`, `order_date`, `id`), (`priority`, `order_date`, `id`), (`customer_id`, `order_date`, `id`), (`assigned_to`, `status`, `order_date`, `id`), and `order_date`. These cover the required list filters and stable pagination/sorting. Add full-text/search infrastructure only after observing actual query patterns; customer/product/employee search can initially use indexed joins and carefully bounded queries.
- Order items: (`order_id`, `id`) and `product_id`.
- Histories/notes: (`order_id`, `created_at`). Inventory: (`product_id`, `created_at`) and `order_id`.
- Audit: (`subject_type`, `subject_id`, `created_at`), (`actor_id`, `created_at`).
- Use FK `RESTRICT` for customer/product/order references where deleting referenced business data would break financial history. Soft deletion is the normal removal path. Use `SET NULL` for optional user actor/assignee references so employee removal does not erase orders or audit history. Use cascading only for pure mapping/pivot rows.
- Avoid a wide index on every filter. Confirm choices with MySQL `EXPLAIN` using realistic volumes; order list pagination should use cursor pagination for deep result sets where possible.

## Order and stock transaction rules

1. Validate customer, active products, quantities, allowed status transition, and permissions in Laravel.
2. In one database transaction, lock affected product rows (`SELECT ... FOR UPDATE`) when reserving/releasing stock, recalculate all prices/tax/discounts from trusted server-side rules, write the order and item snapshots, and append activity/history/audit records.
3. Reserve stock when an order is confirmed (or at the explicitly chosen business transition); cancellation releases any reservation exactly once. Fulfillment converts the reservation to a final stock deduction. Store each delta in `inventory_movements` and update `products.stock_quantity` under the same lock/transaction.
4. Treat `orders.status` as the current state and `order_status_histories` as the immutable transition record. Enforce the transition graph in application logic and write both atomically.
5. Exclude soft-deleted rows from normal application queries while retaining them for authorized audit/history views. Reports should define whether cancelled/deleted orders count and use that definition consistently.

## Assessment requirements covered

This schema supports role-based access, order CRUD and assignment, pricing snapshots, lifecycle transitions, notes/activity, audit history, customer/product management, stock handling, notifications, dashboard aggregates, and indexed order filtering. API authentication, policies, request validation, transaction services, seed data, and automated tests are application work built on top of this initial database design.

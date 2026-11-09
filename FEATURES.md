# Porto Asset Management — Feature Inventory

This document describes features found in the application code, views, database migrations, and tests. It is an inventory of the current implementation, not a roadmap. A route or controller method is not considered a finished feature unless its workflow is implemented in the application.

## What the application does

Porto Asset Management is a Laravel web application for managing properties/assets, tenants, rental contracts, invoices, and payment status. It supports multiple regions (`wilayah`) and gives staff access only to records associated with their assigned region, while Admin and Master Admin accounts have global access.

The interface is rendered with Blade and styled with Tailwind CSS. Alpine.js is used for interactive page elements. Asset photos can be stored in S3-compatible storage; payment proof files use Laravel's `public` disk.

## Roles, sign-in, and regional access

The application defines three role values:

| Role | Value | Access |
|---|---:|---|
| Master Admin | `0` | Global access |
| Admin | `1` | Global access |
| Staff | `2` | Restricted to the staff member's assigned region |

- The root page redirects to sign-in. Dashboard and resource pages require authentication.
- A user must be active to sign in. Successful sign-in regenerates the session; sign-out invalidates the session and regenerates the CSRF token.
- Admin and Master Admin can view and filter records across regions.
- Staff asset, rental, tenant, and payment lists and detail pages are scoped to their assigned region. Staff cannot use a region filter to view another region.
- Staff without an assigned region do not receive dashboard data.
- Staff retain create/edit/cancel/update capabilities where implemented, but only for records in their region. A new asset's region is taken from the staff account rather than trusted from submitted form data.
- Regional access is implemented using reusable query scopes and is covered by feature tests.

## Dashboard

The dashboard provides an operational summary, including:

- Total assets and counts by asset status, with an occupancy rate.
- Tenant and rental counts.
- Overdue payment count, collected revenue, and outstanding revenue.
- Rentals approaching their end date within the next 30 days.
- Recent payments.
- A regional summary.

Global roles can filter dashboard data by region. Staff see their assigned region only.

## Assets and property photos

### Asset management

- Asset listing supports text search over asset code, name, and address, pagination, and region filtering for global roles.
- Asset records capture their code, name, category, region, address, optional coordinates, status, purchase date, acquisition value, and notes.
- Supported asset statuses are `Available`, `Occupied`, `Maintenance`, and `Reserved`.
- If an asset code is omitted during creation, the application generates one using the category name and a sequence-like number.
- Coordinates are validated against latitude/longitude ranges; acquisition value must be nonnegative.
- Staff asset creation and update are constrained to the staff member's region.
- Asset deletion is blocked when the asset has an active rental. Assets use soft deletion so historical rental records can remain available.

### Photos

- Asset creation/update accepts up to five JPG, JPEG, PNG, or WEBP images, up to 5 MB each.
- When updating an asset, the five-image limit includes photos already attached to the asset; uploads append photos rather than replacing existing photos.
- Photo files are stored under an asset-specific path on the configured S3 disk. Photo records track metadata and whether a photo is primary.
- Asset details show photos in an interactive gallery/lightbox. Photo URLs use a temporary S3 URL where available, with disk URL fallbacks.
- The project must have valid S3 storage configuration for the intended private/temporary URL behavior.

## Tenants

- Tenant information is collected as part of the rental creation workflow. The rental form can use an existing tenant or collect a new tenant.
- Tenant information includes identity and contact fields such as NIK, phone number, and email, with format and length validation. New tenant NIK values must be unique and 16 digits.
- Tenant records have a generated year-based tenant code.
- Tenant lists and details are region-scoped for Staff based on the tenant's rentals; global roles can view tenant records across regions.
- Tenant records use soft deletion. Deletion is blocked while the tenant has an active rental, preserving rental history.
- Rental records retain tenant-name snapshots for historical display, including when a tenant is later soft-deleted.

**Not implemented as a verified standalone workflow:** the tenant resource declares create/store routes, but the tenant controller does not implement those actions. The controller's edit action also points to a view that is not present in the discovered views. Tenant creation is available through rental creation instead.

## Rentals and contracts

### Creating a rental

- Rental creation supports an existing or newly entered tenant and an asset that is currently available.
- The form captures billing cycle, start and end dates, price, and deposit, and displays a contract number preview.
- Billing cycles are `Weekly`, `Monthly`, and `Yearly`.
- The end date must be after the start date. The application rejects an asset that is not available or already has an active, unexpired rental.
- A rental whose end date is already in the past can be created; it is assigned `Finished`. Otherwise, it is assigned `Active` and its asset becomes `Occupied`.
- Staff may create rentals only for assets in their assigned region.
- Contract numbers follow `CTR-YYYY-MM-#####`. Opening the form previews a number without reserving it. Creation reserves the number using a database-backed sequence with row locking to avoid the previous latest-record-plus-one concurrency issue.

### Rental lifecycle and history

- An active rental can be cancelled. Cancellation changes its status to `Cancelled` and makes its asset available.
- Expired `Active` and `Pending` rentals are changed to `Finished` during status synchronization.
- Synchronization also reconciles asset occupancy: assets with an active, unexpired rental are occupied; assets without one are released.
- Rental details show contract information, status, price, deposit, tenant and asset information, and invoice/payment information.
- Rental records retain tenant-name and asset-name snapshots so history can remain readable after associated records are soft-deleted.
- Staff rental lists, details, creation, and cancellation are limited to rentals associated with their region.

**Not implemented:** rental edit/update routes do not change rental data; their controller methods redirect to the rental details instead.

## Invoices, payments, and billing status

### Invoice creation and numbering

- Each manually created rental creates one invoice. Recurring invoice generation by billing cycle is not implemented.
- Invoice due date is set to the rental end date.
- Invoice numbers follow `INV-YYYY-MM-#####` and use the same database-backed, locked sequence approach as contract numbers.
- A migration backfills monthly sequence state from existing contract and invoice numbers.

### Payment recording

- Rental creation can include an optional initial payment.
- Payment information includes cumulative amount paid, payment date, payment method, and an optional proof file.
- Positive payment amounts require a payment date.
- Initial payment proof accepts JPG, JPEG, PNG, or PDF files up to 2 MB and is stored on the configured `public` disk.
- Payment details allow updating the existing invoice's cumulative `paid_amount`; a partial payment updates that value rather than creating a separate transaction record.
- Payment updates do not replace the original proof file.
- A payment update cannot exceed the invoice amount. There is no separate immutable payment/receipt history for installments.

### Payment statuses and penalties

Supported payment statuses are `Unpaid`, `Partial`, `Paid`, and `Overdue`.

- The grace period is 3 days for Weekly, 7 days for Monthly, and 30 days for Yearly billing.
- After the applicable grace period, the penalty is the greater of 5% of the invoice amount or 50.
- Remaining amount calculations include the penalty. The displayed Total Payment is `paid_amount + penalty`.
- A fully paid invoice remains `Paid` without a penalty.
- The project checklist records product decisions still open around overpayments relative to invoice-plus-penalty and whether immutable payment history is required. The current payment update validation does not allow an amount above the invoice amount.

### Status synchronization

- Successful Admin/Master Admin login triggers rental/payment status synchronization.
- A scheduled task runs synchronization daily at 00:05 and is configured to prevent overlapping runs.

## Record lifecycle and data integrity

- Assets and tenants use soft deletion; rental history retains name snapshots and can access soft-deleted related records for historical display.
- Deleting an asset or tenant with an active rental is blocked.
- Migrations define foreign-key deletion rules and indexes for core relationships, regional scoping, statuses, and dates.
- The checklist records migration rollback/re-migration and clean-database migration checks as completed.

## Pages and interaction patterns

- The application uses Blade templates with the shared application layout and Vite-managed Tailwind CSS.
- Alpine.js is initialized in the frontend entrypoint and supports interactive elements such as the asset photo gallery.
- Asset, rental, tenant, and payment pages include list/detail workflows where implemented. Payment detail is available through the payment list's View action.
- No separate API feature set was identified in the application routes.

## Tests found

Feature tests cover the principal workflows and important business rules, including:

- Regional Staff scoping and forbidden access to other regions.
- Rental and payment lifecycle/status synchronization.
- Overdue, partial, full, and overpayment-related payment scenarios.
- Contract/invoice document numbering.
- Record lifecycle and historical behavior around soft deletion.

The project fix checklist still calls out running the full Pest suite and Pint, along with release checks such as concurrent document creation and manual role verification. This document does not claim those outstanding checks have been completed.

## Declared routes or operational items that are not complete

- Tenant standalone create/store actions are declared but not implemented; tenant creation is done during rental creation.
- The tenant edit action references a view that was not found.
- Rental edit/update actions do not persist changes.
- Payment resource routes exist beyond the implemented list, detail, and update methods; additional resource actions should not be assumed to work.
- Asset-category CRUD code and routes exist, but the category route uses an `admin` middleware alias not registered in the current middleware configuration, and category views were not found. A complete category-management UI is therefore not verified.
- The fix checklist marks login throttling, operational logging for failed status refreshes/uploads, production storage/security configuration, and project-specific setup documentation as outstanding.
- Review seeded account configuration before using the application outside local development; do not rely on development seed data as production credentials.

## Main implementation areas

- Routes: `routes/web.php`, `routes/console.php`
- Authentication and dashboard: `app/Http/Controllers/Auth/`, `app/Http/Controllers/DashboardController.php`
- Asset, tenant, rental, payment, and category behavior: `app/Http/Controllers/`
- Validation: `app/Http/Requests/`
- Domain models and query behavior: `app/Models/`
- Status synchronization: `app/Services/SystemStatusSynchronizer.php`
- UI: `resources/views/`, `resources/css/`, `resources/js/`
- Schema and data setup: `database/migrations/`, `database/seeders/`
- Test coverage: `tests/Feature/`, `tests/Unit/`
- Remaining technical/product decisions: `PROJECT_FIX_CHECKLIST.md`

# Asset Management

> Rental asset management for properties, tenants, contracts, invoices, and payments.

Asset Management brings day-to-day rental operations into one system. It connects assets, tenants, rental contracts, payment history, and regional operations so a team can see what is available, occupied, reserved, overdue, or close to expiry.

## At a glance

```text
Asset + Tenant
      │
      ▼
Create rental contract
      │
      ├── Creates an invoice
      ├── Reserves or occupies the asset
      └── Can record an initial payment and proof
              │
              ▼
       Payment history & status tracking
              │
              ▼
 Dashboard, overdue monitoring, and expiring-contract alerts
```

| Area | Capability |
| --- | --- |
| Dashboard | Availability, occupancy, active/pending contracts, arrears, rent totals, upcoming expirations, and recent payments. |
| Assets | Asset catalog, category, location, acquisition value, operational status, and multiple photos. |
| Tenants | Identity and contact data, rental history, and outstanding-balance visibility. |
| Rentals | Weekly, monthly, and yearly contracts with automatic lifecycle handling. |
| Payments | Partial payments, penalties, append-only transaction history, notes, and proof uploads. |
| Regions | Staff access is restricted to their assigned `wilayah`. |
| Security | Authenticated access, role checks, regional authorization, login throttling, and private proof delivery. |

## Core workflows

### Asset management

Create assets with a category, location, status, purchase date, acquisition value, notes, and up to five photos. Acquisition values accept Indonesian Rupiah input formatting such as `5.000.000` while storing a plain numeric value.

| Status | Meaning |
| --- | --- |
| `Available` | Can be assigned to a new rental. |
| `Reserved` | A future rental is waiting to start. |
| `Occupied` | An active rental is in progress. |
| `Maintenance` | Not available for rental. |

### Rental contracts

When a contract is created, Asset Management can attach an existing tenant or register a new one. It then creates the rental and its invoice in one workflow.

| Contract state | When it applies | Asset state |
| --- | --- | --- |
| `Pending` | The start date is in the future, or the contract awaits its first payment. | `Reserved` |
| `Active` | The contract has started and payment conditions are met. | `Occupied` |
| `Finished` | The end date has passed. | Available when no other active rental applies. |
| `Cancelled` | Staff cancelled it, or an unpaid pending contract was released. | `Available` |

The rental period is validated against the chosen billing cycle, keeping weekly, monthly, and yearly contracts consistent.

### Payments and invoices

Invoices are never edited manually. Each payment produces an append-only history record containing:

- Payment date and method
- Amount received
- Late-day and penalty snapshot
- Staff member who recorded it
- Optional note and payment proof

Payments may be partial. Asset Management applies money to rental price first and then to penalty, prevents overpayment, and retains a complete transaction history.

### Penalties and overdue status

| Billing cycle | Grace period |
| --- | ---: |
| Weekly | 3 days |
| Monthly | 7 days |
| Yearly | 30 days |

After the grace period, the penalty is 1% of the rental price per late day, capped at 35%. When the rental price has been fully covered, the penalty is frozen at the amount due on that date.

### Private payment proofs

Payment proofs accept JPG, JPEG, PNG, and PDF files up to 5 MB. They are intentionally separated from asset photos:

```text
S3 bucket
├── assets/photos/{asset-id}/...
└── payments/proofs/{payment-id}/...
```

Proofs remain private. Asset Management serves them only through an authorized route after validating access to the related invoice and region.

## Access model

| Role | Access |
| --- | --- |
| Master Admin | Global access across all regions. |
| Admin | Global access and asset-category management. |
| Staff | Restricted to the assigned `wilayah`; cannot access another region's records. |

## Technology

- PHP 8.3+
- Laravel 13
- MySQL
- Blade templates
- Tailwind CSS 4, Vite, and Alpine.js
- Pest automated tests
- Amazon S3-compatible object storage through Flysystem

## Local installation

### Requirements

- PHP 8.3 or newer with Laravel's required extensions
- Composer
- Node.js and npm
- MySQL

### Setup

```bash
git clone <repository-url> Asset Management
cd Asset Management

composer install
npm install

copy .env.example .env
php artisan key:generate
```

Update `.env` with your local database details:

```dotenv
APP_NAME=Asset Management
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=Asset Management_app
DB_USERNAME=root
DB_PASSWORD=
```

Run the migrations and build frontend assets:

```bash
php artisan migrate
npm run build
```

Start the local development environment:

```bash
composer run dev
```

This launches the Laravel server, queue listener, and Vite development server. Laravel normally serves the application at `http://127.0.0.1:8000`.

## Object storage

Configure S3-compatible storage before uploading production files:

```dotenv
FILESYSTEM_DISK=s3
AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=ap-southeast-1
AWS_BUCKET=
AWS_URL=
AWS_ENDPOINT=
AWS_USE_PATH_STYLE_ENDPOINT=false
```

Payment proofs use the `s3` disk directly and stay private. Do not make the bucket public merely to view a proof; the application already has an authenticated proof route.

## Scheduled status synchronization

Asset Management synchronizes rental and payment status daily at `00:05`. The scheduled process:

- Releases expired unpaid pending bookings
- Activates eligible pending contracts
- Marks ended contracts as finished
- Updates asset occupancy
- Refreshes overdue invoice status and penalty totals

In production, run Laravel's scheduler every minute:

```cron
* * * * * cd /path/to/Asset Management-app && php artisan schedule:run >> /dev/null 2>&1
```

## Testing

Run all tests:

```bash
php artisan test
```

Run feature tests only:

```bash
php artisan test tests/Feature
```

Feature coverage includes contract lifecycles, payment transactions, penalties, regional access, asset photos, and security hardening.

## Project structure

```text
app/
├── Http/
│   ├── Controllers/     # Workflows and authorization
│   └── Requests/        # Input normalization and validation
├── Models/              # Assets, tenants, rentals, invoices, transactions
└── Services/            # Status synchronization

database/migrations/     # Schema and payment-history migration
resources/views/         # Blade interface
routes/web.php           # Web routes
routes/console.php       # Scheduled tasks
tests/Feature/           # Feature and workflow tests
```

## Operational notes

- Never commit `.env`, database credentials, or object-storage credentials.
- Keep payment proofs in private object storage.
- Configure the scheduler in every deployed environment; rental and payment statuses rely on it.
- Back up the database and object-storage bucket together so payment records and proof files remain consistent.

---

Built with Laravel for practical rental operations.

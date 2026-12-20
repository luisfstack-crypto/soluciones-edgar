<div align="center">

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="public/images/logo-dark.png">
  <source media="(prefers-color-scheme: light)" srcset="public/images/logo.png">
  <img src="public/images/logo.png" alt="Soluciones Edgar" width="320">
</picture>

# Soluciones Edgar

**A Spanish-language platform for purchasing and managing document services, with wallet-based payments, flexible pricing and DocMX fulfillment.**

![PHP 8.3](https://img.shields.io/badge/PHP-8.3-777BB4?style=for-the-badge&labelColor=0d1117&logo=php&logoColor=white)
![Laravel 12](https://img.shields.io/badge/Laravel-12-FF2D20?style=for-the-badge&labelColor=0d1117&logo=laravel&logoColor=white)
![Filament 3.3](https://img.shields.io/badge/Filament-3.3-F59E0B?style=for-the-badge&labelColor=0d1117)
![Livewire 3.7](https://img.shields.io/badge/Livewire-3.7-FB70A9?style=for-the-badge&labelColor=0d1117&logo=livewire&logoColor=white)

![Tailwind CSS 3.4](https://img.shields.io/badge/Tailwind_CSS-3.4-38BDF8?style=for-the-badge&labelColor=0d1117&logo=tailwindcss&logoColor=white)
![Vite 7.3](https://img.shields.io/badge/Vite-7.3-646CFF?style=for-the-badge&labelColor=0d1117&logo=vite&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-4169E1?style=for-the-badge&labelColor=0d1117&logo=postgresql&logoColor=white)
![Railway](https://img.shields.io/badge/Railway-292D3E?style=for-the-badge&labelColor=0d1117&logo=railway&logoColor=white)

[Features](#features) · [Architecture](#architecture) · [Local Setup](#local-setup) · [Testing](#testing) · [Deployment](#deployment)

</div>

## Panels

| Administration · `/admin` | Client dashboard · `/app` |
| --- | --- |
| Manage users, services, pricing, orders, deposits, transactions, promotions and announcements. Access requires the user's `is_admin` flag. | Browse services, purchase documents, track fulfillment, download results, request wallet recharges and review transactions. |

<!-- Screenshots: add sanitized dark-mode Admin and Client captures here -->

## Features

| Module | Capabilities |
| --- | --- |
| **Catalog & orders** | Categorized services, configurable forms, required-field validation, availability schedules, maintenance controls, fulfillment tracking, document downloads and order exports in both panels. |
| **Single & batch purchases** | Individual orders, queued batch processing, balance checks, quote confirmation, purchase snapshots and settlement records. |
| **Wallet & deposits** | Prepaid balances, proof uploads, administrative approval or rejection, transaction history and refunds for rejected orders. |
| **Recharge promotions** | Fixed or percentage bonuses, validity windows, minimum deposits, optional tier restrictions and per-user limits. The highest eligible bonus is credited separately on approval. |
| **Flexible pricing** | Default and assigned tiers, inherited base discounts, per-service overrides, price previews and below-cost confirmation. |
| **DocMX integration** | Provider submission, field normalization, webhook processing, guarded status transitions, document recovery and on-demand reconciliation. |
| **Communications** | Severity-ordered announcements, mandatory read acknowledgements, Filament notifications and account, order and deposit emails. |

## Tech stack & requirements

<details>
<summary>Package constraints and locked versions</summary>

Constraints come from `composer.json` and `package.json`. Resolved versions come from `composer.lock` and `package-lock.json`.

| Component | Declared constraint | Locked version |
| --- | --- | --- |
| PHP | `^8.3.36` | — |
| Laravel | `^12.0` | 12.51.0 |
| Filament | `^3.2` | 3.3.48 |
| Livewire | `^3.6.4` | 3.7.10 |
| Livewire Volt | `^1.7.0` | 1.10.2 |
| Vite | `^7.0.7` | 7.3.1 |
| Laravel Vite plugin | `^2.0.0` | 2.1.0 |
| Tailwind CSS | `^3.1.0` | 3.4.19 |
| Tailwind CSS Vite plugin | `^4.0.0` | 4.2.0 |
| AWS S3 Flysystem adapter | `^3.32` | 3.32.0 |
| Brevo PHP SDK | `^2.0` | 2.0.14 |
| Symfony Brevo Mailer | `^7.4` | 7.4.0 |
| OpenSpout | `^4.32` | 4.32.0 |
| PHPUnit | `^11.5.3` | 11.5.53 |

The frontend declares both Tailwind CSS 3 and the separate `@tailwindcss/vite` 4 package.

</details>

### Development prerequisites

- PHP 8.3.36 or a compatible PHP 8.x release, with the Composer-required extensions, including `intl` and `zip`, plus `pdo_pgsql` for PostgreSQL and `pdo_sqlite` for tests.
- Composer and npm.
- Node.js 20.19+ on the 20.x series or 22.12+ on a newer supported series, as required by the locked Vite packages. Nixpacks selects Node.js 20.
- A dedicated local PostgreSQL database. The repository does not pin a PostgreSQL server version.
- S3-compatible storage and authorized external-service settings when testing the corresponding integration flows.

## Architecture

```mermaid
flowchart LR
    Client["Client /app"] --> Pricing["PricingService"]
    Pricing --> Checkout["Single / Batch Checkout<br/>Quote recheck and balance locks"]
    Checkout -->|"Single"| Orders["Orders"]
    Checkout -->|"Batch"| Batch["ProcessBatchOrderJob"]
    Batch --> Orders
    Orders --> DocMX["DocMxService"]
    DocMX --> Provider["DocMX provider"]
    Provider --> Webhook["POST /webhook/docmx"]
    Provider -->|"Status response"| Sync["docmx:sync-orders"]
    Webhook --> Update["DocMxOrderUpdate"]
    Sync --> Update
    Update --> Storage["S3 result storage"]
    Admin["Admin /admin"] -->|"Manage pricing"| Pricing
    Admin -->|"Approve deposits"| Promotions["RechargePromotionService"]
    Promotions --> Wallet["Wallet credit"]
    Wallet --> Checkout
```

<details>
<summary>Architecture directory map</summary>

| Location | Responsibility |
| --- | --- |
| `app/Providers/Filament/` | Admin and client panel registration, routes and authentication configuration. |
| `app/Filament/Resources/` and `app/Filament/Dashboard/` | Administrative resources, customer-facing pages, purchase forms and widgets. |
| `app/Models/` | Eloquent models for users, services, orders, transactions, pricing tiers, promotions and banners. |
| `app/Services/PricingService.php` | Effective-tier selection, price resolution, override validation and cost warnings. |
| `app/Services/RechargePromotionService.php` | Promotion eligibility, bonus calculation and transactional deposit approval. |
| `app/Services/DocMxService.php` and `app/Services/DocMxOrderUpdate.php` | Provider API access, payload normalization, status reconciliation and result document storage. |
| `app/Observers/` | Order and deposit lifecycle effects, wallet operations and notifications, registered by `AppServiceProvider`. |
| `app/Jobs/ProcessBatchOrderJob.php` | Processing of prepaid batch orders using recorded settlement amounts and refund handling. |
| `app/Http/Controllers/DocMxWebhookController.php` | DocMX callback handling. |
| `app/Console/Commands/` | Schema and order audits, provider synchronization and operational commands. |
| `database/migrations/` and `database/seeders/` | Database schema history and initial data. |
| `routes/`, `resources/` and `tests/` | HTTP and console route definitions, interface assets and automated tests. |

</details>

### Pricing & purchase safety

- **Tier resolution** — `PricingService` selects the customer's active assigned tier or falls back to the default tier where applicable. The price starts from the public service price and applies the tier's `base_discount_pct` unless a service-specific override exists.
- **Overrides** — Each service and tier pair supports a fixed price, fixed monetary discount or percentage discount. Returning to inherited mode removes the stored override.
- **Cost guard** — Admin pricing forms validate override ranges and require explicit confirmation for prices below the DocMX cost. Previews show the effective price after the largest active percentage-based recharge bonus and flag potential losses.
- **Checkout** — Single and batch purchases recheck quotes against locked service and user records before accepting payment. Changed quotes require renewed confirmation. Batch checkout also checks the quoted quantity.
- **Financial records** — Orders retain the purchase price and service price/cost snapshots. Batch settlements preserve the prepaid amount. Deposit approval locks the relevant records, rechecks the promotion quote and guards against duplicate credit.

### DocMX reconciliation

- The order model submits eligible orders to DocMX after creation, deferring submission until transaction commit when necessary.
- `POST /webhook/docmx` and the synchronization command share update logic that checks matching identifiers and permitted status transitions.
- Completed orders with missing documents can recover their results through reconciliation.

The following application commands are available:

| Command | Purpose |
| --- | --- |
| `php artisan docmx:sync-orders` | Preview reconciliation for active provider orders and completed orders missing documents. |
| `php artisan docmx:sync-orders --apply` | Apply matching status updates and document recovery. |
| `php artisan services:audit-schema` | Audit service form schemas. |
| `php artisan orders:audit-required` | Audit required fields in existing orders. |

Reconciliation requires access to the configured provider and database. The audit commands inspect existing records.

## Local setup

Run these steps from the repository root after cloning. Use a new or dedicated local database and development-only credentials.

1. **Install PHP dependencies and initialize the environment.**

   ```bash
   composer install
   if [ ! -f .env ]; then
       cp .env.example .env
       php artisan key:generate
   fi
   ```

   Generate the application key for a new local environment. Preserve any existing key for an established installation.

2. **Configure PostgreSQL and local mail.**

   Create an empty local PostgreSQL database. In `.env`, set `DATABASE_URL` to its connection URL, select `pgsql` for `DB_CONNECTION` and use `log` for `MAIL_MAILER`. Review the [environment reference](#environment-variables).

3. **Initialize the local schema and seed data.**

   ```bash
   php artisan migrate
   php artisan db:seed
   php artisan db:seed --class=PricingTierSeeder
   ```

   `DatabaseSeeder` calls `AdminSeeder` and `ServicesSeeder`. The admin seeder creates or updates a predefined account, so review its source and secure the local account before use. The service seeder populates categories and catalog entries. `PricingTierSeeder` is separate from the default seeder. Use seeders only against a disposable or explicitly designated development database.

4. **Install and build frontend assets.**

   ```bash
   npm install
   npm run build
   php artisan storage:link
   ```

5. **Start the application.**

   ```bash
   php artisan serve
   ```

   Visit `/admin` or `/app` at the local address reported by Artisan. For frontend development, run `npm run dev` in another terminal.

### Queue worker

The example environment uses the synchronous queue driver. For a database-backed queue, select `database` for `QUEUE_CONNECTION` and run in a separate terminal:

```bash
php artisan queue:work --tries=3
```

Alternatively, `composer dev` starts Artisan Serve, a queue listener, Pail and the Vite development server together.

DocMX submission, webhook validation and S3 document handling require additional integration configuration. Use isolated development resources before exercising purchase or fulfillment workflows.

## Environment variables

Supply environment-specific settings locally or through the deployment environment.

<details>
<summary>Environment variable reference</summary>

Names are drawn from `.env.example`.

| Purpose | Variable | Description |
| --- | --- | --- |
| Application | `APP_NAME` | Application name. |
| Application | `APP_ENV` | Runtime environment. |
| Application | `APP_KEY` | Laravel encryption and signing key. |
| Application | `APP_DEBUG` | Debug output setting. |
| Application | `APP_URL` | Application base URL. |
| Application | `APP_LOCALE` | Default application language. |
| Database | `DB_CONNECTION` | Database driver. |
| Database | `DATABASE_URL` | PostgreSQL connection URL. |
| Sessions | `SESSION_DRIVER` | Session persistence driver. |
| Queues | `QUEUE_CONNECTION` | Queue connection and execution mode. |
| Storage | `FILESYSTEM_DISK` | Default filesystem disk. |
| Storage | `AWS_ACCESS_KEY_ID` | S3-compatible access key identifier. |
| Storage | `AWS_SECRET_ACCESS_KEY` | S3-compatible secret access key. |
| Storage | `AWS_DEFAULT_REGION` | Storage region. |
| Storage | `AWS_BUCKET` | Object storage bucket. |
| Storage | `AWS_ENDPOINT` | Custom object storage API endpoint. |
| Storage | `AWS_URL` | Custom object storage URL. |
| Storage | `AWS_USE_PATH_STYLE_ENDPOINT` | Path-style bucket addressing setting. |
| Mail | `MAIL_MAILER` | Mail transport. |
| Mail | `MAIL_FROM_ADDRESS` | Default sender address. |
| Mail | `MAIL_FROM_NAME` | Default sender name. |
| External APIs / mail | `BREVO_API_KEY` | Brevo authentication key. |

</details>

**DocMX:** The example environment omits the provider API and webhook settings. Consult `DocMxService` and `DocMxWebhookController` for the required integration configuration. Result documents are stored explicitly on the S3 disk by `DocMxOrderUpdate`.

## Testing

Run the project's Composer test script:

```bash
composer test
```

It clears the configuration cache and executes `php artisan test`. For a targeted test file:

```bash
php artisan test tests/Feature/PricingTierTest.php
php artisan test tests/Feature/RechargePromotionTest.php
php artisan test tests/Feature/DocMxOrderStatusTest.php
```

`phpunit.xml` defines Unit and Feature suites and configures SQLite in memory, array-backed mail, cache and sessions, and synchronous queues. Some feature tests also configure their own isolated SQLite connections. Ensure the test process uses the intended SQLite configuration before running tests, especially if the shell exports database settings.

The tests cover pricing tiers, recharge promotions, service availability and maintenance, order validation, DocMX status handling, document download errors, announcements and authentication.

Additional checks:

```bash
find app routes database tests -name '*.php' -print0 | xargs -0 -n1 php -l
npm run build
```

PHP syntax checks inspect source files without connecting to a database. The frontend build verifies that Vite can compile the assets.

## Deployment

The repository includes `nixpacks.toml` for the deployment build and startup flow.

| Stage | Configured behavior |
| --- | --- |
| Setup | Install PHP 8.3, Composer for PHP 8.3 and Node.js 20. |
| Build preparation | Create Laravel cache and framework storage directories. |
| Frontend build | Run `npm install` and `npm run build`. |
| PHP dependencies | Run `composer install --no-dev --optimize-autoloader --no-interaction --no-progress`. |
| Application caches | Run `php artisan config:cache`, `php artisan event:cache`, `php artisan route:cache` and `php artisan view:cache`. |
| Startup | Run `php artisan storage:link`, start `php artisan queue:work --tries=3` in the background and serve the application on all interfaces at Railway's assigned port. |

Configure the Railway PostgreSQL connection through `DATABASE_URL` with the PostgreSQL driver. Supply the application key, mail and external integration configuration, object storage settings and queue connection through Railway's environment configuration. The DocMX services and webhook controller read provider settings directly from the runtime environment, so ensure those settings are injected into the service when configuration caching is enabled. Disable debug output in production.

### Pre-deploy command

The Nixpacks build and start commands omit migrations. Configure the following Railway Pre-deploy Command for the application service (this setting is managed outside the repository):

```bash
php artisan migrate --force
```

This is an operator configuration step. Review pending migrations and the target database before deploying. Seed data is managed separately and should only be applied to a production database through an explicitly reviewed provisioning operation.

The startup command creates the public storage link and launches the queue worker alongside the web process. A persistent asynchronous queue connection is needed to process queued work independently of web requests. The repository does not register scheduled tasks in `routes/console.php` or start a Laravel scheduler in Nixpacks. DocMX reconciliation is available through the manual Artisan command described above.

## Conventions & operational safety

<details>
<summary>Development and operational guidelines</summary>

- Use English for source code, identifiers and commit messages, and Spanish for user-facing interface text.
- Add forward, additive migrations for new schema changes and review their impact on existing records before deployment.
- Keep secrets and environment-specific configuration out of version control. Use development credentials and resources for local integration testing.
- Verify the target database before running migrations, seeders or commands that apply order or wallet changes.
- Avoid destructive database commands in production.
- Preview DocMX reconciliation and review the results before applying updates.
- Preserve financial history, purchase snapshots and transaction records when changing pricing or settlement behavior.

</details>

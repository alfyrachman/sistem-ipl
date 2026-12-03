# IPL Laravel Application

## Project Shape
- Laravel 11 / PHP 8.2 application; web entrypoints are `routes/web.php` and `routes/console.php`.
- Controllers are split into `app/Http/Controllers/Admin`, `Auth`, `User`, and `Payment`; domain orchestration is in `app/Services`.
- Main UI is Blade under `resources/views/admin`, `resources/views/user`, `resources/views/auth`, plus `resources/views/layouts/app.blade.php`.
- The application is implemented, not a blank Laravel skeleton: auth, billing, Midtrans payments, finance, arrears, reports, and C4.5 prediction are present.

## Commands And Environment
- Install PHP dependencies with `composer install`; frontend dependencies are locked in `package-lock.json`, so use `npm install` before `npm run dev` or `npm run build`.
- Setup from `.env.example` with `php artisan key:generate` and `php artisan migrate`. The example defaults to SQLite, while the local project/test environment may use MySQL; set `DB_*` explicitly.
- `.env.example` enables `SESSION_SECURE_COOKIE=true`; local HTTP development needs it set to `false` or login cookies will not work.
- Run the app with `php artisan serve`; Vite is separate via `npm run dev`. Vite entrypoints are only `resources/css/app.css` and `resources/js/app.js` unless `vite.config.js` changes.
- Run all tests with `php artisan test`; focus one test with `php artisan test --filter=TestMethodOrClass`.
- Check formatting with `./vendor/bin/pint --test`; apply formatting with `./vendor/bin/pint`. Existing violations are in `bootstrap/providers.php`, `config/auth.php`, and `tests/Feature/MidtransWebhookTest.php`.

## Tests And Data
- `phpunit.xml` does not override the database to SQLite: feature tests using `DatabaseTransactions` run against the active configured database. Migrate that database first and never use destructive refreshes against valuable data.
- Midtrans tests mock `PaymentService::snapCreateTransaction`; do not make tests call the real gateway.
- `DatabaseSeeder` calls `ResearchDatasetSeeder`, which requires an existing admin, reads `storage/app/c45/C45_MODEL_FINAL_KIOS40_7PERIODE.xlsx`, and deletes all non-admin IPL data. It throws in production; do not run it casually.
- The seeder does not create the admin or `fund_types`; finance requires manually created active `FundType` rows. Seeded warga require a forced password change and receive a lowercase `type+block+number` initial password.

## Domain Rules
- Roles are exactly `admin` and `user`. Admin routes use `role:admin`; user queries and policies must be scoped to the authenticated owner. Navigation visibility is not authorization.
- `Property` payment objects are distinct `rumah` and `kios`; retain `pemilik`/`penyewa` ownership. `Resident`/KK data is separate from the payment object.
- Tariffs use `FeeComponent` and time-bounded `FeeRate`; `InvoiceGenerationService` selects the latest applicable active rate. Current totals are Rumah Rp75.000/month and Kios Rp40.000/month, but do not hardcode tariffs.
- Invoice items snapshot component amounts. Due dates are the 10th. Empty properties are excluded from normal generation and bulk payment and use `generateForEmptyProperty` with `empty_rate`.
- Individual payments set `PaymentTransaction.invoice_id`; bulk payments use a null `invoice_id` plus `payment_transaction_invoice`. Keep invoices, payment transactions, and statuses separate.
- Midtrans webhook processing is public and CSRF-exempt, but requires signature and gross-amount verification. Never trust client-supplied payment amounts.
- Arrears derive from unpaid invoices; 3+ unpaid months are `Perlu Penanganan`. `Sanction` has no creation flow; do not invent a conflicting one.
- Finance balances derive from `FinancialTransaction` income minus expense per active `FundType`; do not add manual balance editing or extra fund categories.
- C4.5 uses the fixed read-only tree in `config/c45.php` via `C45PredictionService`, deriving attributes only from actual invoice/payment history over a seven-period rolling window. Do not fabricate metrics or mutate billing state.

## Security Wiring
- Middleware aliases `role` and `password.forced` are registered in `bootstrap/app.php`; forced-password users are redirected to `/change-password`.
- `/payment/midtrans/notification` is the only CSRF exception. Trusted proxy headers are configured there.
- Login uses `username`, not email. `app/helpers.php` is Composer-autoloaded and provides `rupiah()` plus payment label helpers.

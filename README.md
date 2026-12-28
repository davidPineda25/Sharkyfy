# Sharkyfy

An online store where every product is a 3D object the customer can turn and recolor before buying it.

- `Backend/laravel`: REST API. Laravel 12, Sanctum tokens, Spatie permissions, MySQL.
- `Frontend/vue-project`: storefront and admin panel. Vue 3, TypeScript, Tailwind 4, Three.js.

## Run it locally

You need MySQL 8 running, PHP 8.2+ (with `pdo_mysql`, `mbstring`, `openssl`, `curl` and `fileinfo`), Composer, and Node 22.12+.
The setup creates the `dbecommerce` database with the account `root` and no password, which is Laragon's default.
For another account, copy `Backend/laravel/.env.example` to `.env`, change the `DB_` values and run
`php artisan key:generate` before the setup.

| | Windows (PowerShell) | macOS / Linux |
|---|---|---|
| Once | `powershell -ExecutionPolicy Bypass -File .\setup.ps1` | `./setup.sh` |
| Every time | `powershell -ExecutionPolicy Bypass -File .\start.ps1` | `./start.sh` |

In VS Code, `Ctrl+Shift+B` starts both services (`.vscode/tasks.json`).

Then open http://localhost:5173. Demo accounts, all with the password `sharky123`:

| Email | Role |
|---|---|
| admin@sharkyfy.test | Admin: everything |
| editor@sharkyfy.test | Editor: catalog, stock, reviews, and orders without changing them |
| customer@sharkyfy.test | Customer |

To start again with fresh demo data: `php artisan migrate:fresh --seed` inside `Backend/laravel`.

Emails are written to `Backend/laravel/storage/logs/laravel.log` instead of being sent.

## Backend layers

```
app/
  Domain/          Business rules. Plain PHP, no Laravel.
  Application/     Use cases (PlaceOrder, PayOrder, SaveProduct...) and read interfaces (*Queries).
  Infrastructure/  Eloquent models, repositories, payment gateway, mail, storage.
  Http/            Controllers, form requests, resources.
  Providers/       Connects each Domain or Application interface with its implementation.
```

Dependencies point inwards, and `tests/Unit/ArchitectureTest.php` fails if a layer breaks that rule.
Writes go through entities and repositories. Reads go through `*Queries`, which return data ready to show.

## Checks

```
cd Backend/laravel      && php artisan test && vendor/bin/pint --test
cd Frontend/vue-project && npm run type-check && npm run lint && npm run build-only
```

Tests use an in-memory SQLite database (`pdo_sqlite`), so they never touch your MySQL data.

## Payments

`SandboxPaymentGateway` simulates payments and refuses to run in production. To charge for real, implement
`App\Domain\Payment\PaymentGateway` for the chosen provider and register it in `OrderServiceProvider`. Providers
that confirm later through a webhook also need an endpoint that settles the pending payment.

## 3D models

Models are built with code in `Frontend/vue-project/src/three/models.ts`. To add one, write a builder, add it to
`BUILDERS`, and add its key to `MODELS` in `ProductEditView.vue`. Products without a model show their photos.

## Going to production

- Set `APP_ENV=production`, `APP_DEBUG=false`, a MySQL or PostgreSQL connection, `CORS_ALLOWED_ORIGINS`, `FRONTEND_URL` and `MEDIA_DISK=s3` (after `composer require league/flysystem-aws-s3-v3`).
- Set `VITE_API_URL` when building the frontend.
- Run `php artisan schedule:run` every minute: it releases the stock of orders that were never paid.
- Only roles are seeded outside the local environment. Create the first admin by registering an account and running
  `php artisan tinker --execute="App\Infrastructure\Persistence\Eloquent\Models\UserModel::where('email', 'you@example.com')->first()->syncRoles(['admin'])"`.

More: [database](docs/DATABASE.md) and [API](docs/API.md).

# Sharkyfy

An online store for home, fashion, tech and outdoor products, with an admin panel.

- `Backend/laravel`: REST API. Laravel 12, Sanctum tokens, Spatie permissions, MySQL.
- `Frontend/vue-project`: storefront and admin panel. Vue 3, TypeScript, Tailwind 4.

## Run it locally

You need MySQL 8 running (in Laragon, **Start All**), PHP 8.2+, Composer and Node 22.12+. Then use any of these:

- `start.cmd` on Windows, or `./start.sh` on macOS and Linux
- `npm run dev` inside `Frontend/vue-project`
- `Ctrl+Shift+B` in VS Code, with this folder open

All of them run `scripts/start.mjs`. It installs what is missing, creates `.env` and the `dbecommerce` database with demo data
the first time, and starts the API and the storefront together. It finds the PHP and Composer that come with Laragon even when
they are not in PATH. It connects as `root` without a password: change the `DB_` values in `Backend/laravel/.env` for another account.

Then open http://localhost:5173. Demo accounts, all with the password `sharky123`:

| Email | Role |
|---|---|
| admin@sharkyfy.test | Admin: everything |
| editor@sharkyfy.test | Editor: catalog, stock, reviews, support, and orders without changing them |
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

## Demo catalog

157 products in 13 categories, with real photos under an open license (CC BY 4.0). The credit has to stay visible: the store
shows it at `/legal/photo-credits`, and [docs/PHOTO_CREDITS.md](docs/PHOTO_CREDITS.md) explains it. Products, prices, reviews
and orders are examples. Outside the local environment none of them are loaded.

The help texts are in `Frontend/vue-project/src/config/help.ts` and the policies in `src/views/LegalView.vue`. Both are starting
texts: review them before selling for real.

The coupon announced at the top of the store is `STORE_WELCOME_COUPON` in `Backend/laravel/.env`.

## Going to production

- Set `APP_ENV=production`, `APP_DEBUG=false`, a MySQL or PostgreSQL connection, `CORS_ALLOWED_ORIGINS`, `FRONTEND_URL` and `MEDIA_DISK=s3` (after `composer require league/flysystem-aws-s3-v3`).
- Set `VITE_API_URL` when building the frontend.
- Run `php artisan schedule:run` every minute: it releases the stock of orders that were never paid.
- Only roles are seeded outside the local environment. Create the first admin by registering an account and running
  `php artisan tinker --execute="App\Infrastructure\Persistence\Eloquent\Models\UserModel::where('email', 'you@example.com')->first()->syncRoles(['admin'])"`.

More: [database](docs/DATABASE.md) and [API](docs/API.md).

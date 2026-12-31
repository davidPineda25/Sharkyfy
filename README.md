<div align="center">

# Sharkyfy

**A complete online store: a Vue 3 storefront, an admin panel and a Laravel API built on domain-driven design.**

![Laravel 12](https://img.shields.io/badge/Laravel-12-06526a?logo=laravel&logoColor=white)
![Vue 3](https://img.shields.io/badge/Vue-3-0e6f80?logo=vuedotjs&logoColor=white)
![TypeScript](https://img.shields.io/badge/TypeScript-5-06526a?logo=typescript&logoColor=white)
![Tailwind CSS 4](https://img.shields.io/badge/Tailwind_CSS-4-0e6f80?logo=tailwindcss&logoColor=white)
![Three.js](https://img.shields.io/badge/Three.js-3D-06526a?logo=threedotjs&logoColor=white)
![MySQL 8](https://img.shields.io/badge/MySQL-8-0e6f80?logo=mysql&logoColor=white)

![Sharkyfy home page](docs/screenshots/home.webp)

</div>

## About the project

Sharkyfy is a portfolio project by [David Pineda](https://github.com/davidPineda25), planned and delivered the way a
freelance assignment would be: a brief, a scope, small deliveries and a product that can be handed over and run with one
command.

**The brief.** A fictional, growing shop sells furniture, fashion, tech and outdoor products. It needs its own store instead of a
marketplace profile, and a small team has to run it without a developer at hand.

**The goal.** Shoppers find a product, trust it and pay for it in a few steps, on a phone or on a computer. The team manages
the catalog, stock, orders, payments and support from one panel, where each person sees only what their role allows.

> Payments are simulated, and the products, reviews and orders are demo data. The payment gateway is an interface, ready for a
> real provider.

## Highlights

- **Rooms that can be shopped.** The home page opens with photos of furnished rooms, where each dot sits on a product from the
  catalog and shows its price. The dots stay on their products whatever the crop of the screen.
- **A login that reacts to the form.** The brand mark is a 3D sculpture made with Three.js and GSAP. While someone signs up,
  its two ribbons start apart and join as each field is completed. It turns its back while a password is being typed, shakes when
  the form is refused and spins on success. It respects reduced motion, and a small 2D canvas renderer takes over when WebGL is off.
- **Stock that cannot be oversold.** Placing an order reserves its units inside a transaction, and the condition travels with the
  update. Unpaid orders give their units back on a schedule.
- **Orders that never change afterwards.** Each order keeps its own copy of names, prices, address and coupon, so editing the
  catalog does not rewrite history.
- **Architecture protected by tests.** The test suite fails if the domain layer imports the framework or a layer depends on the wrong one.
- **Sessions and personal data under lock.** The session travels in an encrypted cookie that scripts cannot read, and phones and
  addresses are stored encrypted. See [Security](#security).
- **Emails with the same face as the store.** The recovery code, the order receipt and the support answers share one design, with the
  brand mark embedded and a plain text version.
- **Light pages.** The built home page makes 33 requests and downloads 1.2 MB, down from 124 requests and 3.5 MB.
- **One command to run it.** It installs dependencies, creates the database, loads the demo catalog and starts both services. It
  also finds the PHP and Composer that Laragon keeps out of `PATH`.
- **A gallery that follows the color.** Photos belong to a color, so choosing one changes the gallery, the price and the stock.

| Log in | Create account |
|---|---|
| ![Log in page with the 3D brand mark](docs/screenshots/login.webp) | ![Sign-up page with the brand mark being put together](docs/screenshots/register.webp) |

| Recovery email |
|---|
| <img src="docs/screenshots/email.webp" alt="Email with the brand mark and a six-digit recovery code" width="456"> |

## Features

**Shoppers**

- 249 demo products in 19 categories and 6 departments
- Live search, filters that live in the URL, sale prices and ratings
- Bag with coupons, checkout with saved addresses, retry after a declined payment
- Order history, and order tracking for guests
- Wishlist that moves from the browser to the account on login
- Reviews, help center and conversations with support

**Team**

- Dashboard with sales, low stock and pending work
- Products with variants, photos, sale prices and categories
- Stock ledger: who changed what, why and for which order
- Orders, refunds, payments, coupons, reviews and support
- Users with the roles admin, editor and customer, each with its own permissions

| Product | Admin panel |
|---|---|
| ![Product page](docs/screenshots/product.webp) | ![Admin panel](docs/screenshots/panel.webp) |

## Technology

| Area | Tools |
|---|---|
| API | PHP 8.2+, Laravel 12, Sanctum tokens in encrypted cookies, Spatie Permission |
| Storefront and panel | Vue 3, TypeScript, Pinia, Vue Router, Tailwind CSS 4, Vite 7 |
| Motion and 3D | Three.js, GSAP, CSS scroll-driven animations |
| Data | MySQL 8, with SQLite in memory for the tests |
| Quality | PHPUnit, Laravel Pint, vue-tsc, ESLint, Oxlint |

## Architecture

```mermaid
flowchart LR
  Web["Vue storefront and panel"] -->|REST and JSON| Http
  subgraph API["Laravel API"]
    Http["Http<br/>controllers and requests"] --> Application["Application<br/>use cases"]
    Application --> Domain["Domain<br/>business rules"]
    Infrastructure["Infrastructure<br/>Eloquent, mail, payments, storage"] --> Application
    Infrastructure --> Domain
  end
  Infrastructure --> MySQL[(MySQL)]
```

```
Backend/laravel/app/
  Domain/          Business rules. Plain PHP, no Laravel.
  Application/     Use cases (PlaceOrder, PayOrder, SaveProduct...) and read interfaces (*Queries).
  Infrastructure/  Eloquent models, repositories, payment gateway, mail, storage.
  Http/            Controllers, form requests, resources.
  Providers/       Connects each interface with its implementation.
Frontend/vue-project/src/
  api/ stores/ composables/   Data and state
  components/ layouts/ views/ Interface
  three/                      3D scene of the login
docs/                         Setup, deployment, API, database, security and photo credits
scripts/start.mjs             Prepares and starts everything
```

Writes go through entities and repositories. Reads go through `*Queries`, which return data ready to show. Every business context
keeps its own routes, on the API and on the storefront, so a feature can be added without touching the others.

More detail in [the API reference](docs/API.md) and [the database design](docs/DATABASE.md).

## Security

| What | How it is protected |
|---|---|
| Passwords | Bcrypt hash. Nobody can read them back, not even with access to the database |
| Session | Sanctum token inside an `HttpOnly`, `SameSite=Strict` cookie, encrypted with AES-256. The database only keeps its SHA-256 hash, and logging out ends it at once |
| Phones and addresses | Encrypted in MySQL with `APP_KEY`, also in past orders |
| Login and sign-up | Ten attempts per minute |
| Password recovery | Six-digit code by email, valid once for 10 minutes and five attempts. Only its keyed hash is stored |
| Panel | Every route checks the permission of the role on the server |
| Browser | Content Security Policy, no framing and no content sniffing |

[The security guide](docs/SECURITY.md) explains where each value lives, how to look at it and why the store uses revocable
tokens instead of JWT.

## Performance

- OPcache keeps the compiled PHP in memory. It cut a product list from 90 ms to 16 ms on the development machine.
- Photos are read straight from the disk with cache headers, so they never wait for the API.
- The second photo of a card is downloaded only when the pointer reaches it, and Three.js only on the login.
- `start.cmd` opens the built storefront, with 3 scripts instead of 90.

## Getting started

Requirements: MySQL 8 running, PHP 8.2+, Composer and Node 22.12+.

```
git clone https://github.com/davidPineda25/Sharkyfy.git
cd Sharkyfy
```

Then use any of these:

- `start.cmd` on Windows, or `./start.sh` on macOS and Linux: the built store, the fastest to use
- `npm run dev` inside `Frontend/vue-project`: the development version, which follows every change in the code
- `Ctrl+Shift+B` in VS Code, with this folder open

The store opens at http://localhost:5173 with the database `dbecommerce` ready. The default MySQL account is `root` without a
password, and `Backend/laravel/.env` holds the `DB_` values for any other one. Laragon users have a
[step-by-step guide](docs/LOCAL_SETUP.md).

Demo accounts, all with the password `sharky123`:

| Email | Role |
|---|---|
| admin@sharkyfy.test | Admin: everything |
| editor@sharkyfy.test | Editor: catalog, stock, reviews, support, and orders without changing them |
| customer@sharkyfy.test | Customer |

They come from `Backend/laravel/database/seeders/DemoUserSeeder.php`.

## Checks

```
cd Backend/laravel
php artisan test
vendor/bin/pint --test
```

```
cd Frontend/vue-project
npm run type-check
npm run lint
npm run build-only
```

Tests run on an in-memory SQLite database (`pdo_sqlite`), so they never touch the MySQL data.

## Publishing a free demo

The store can run online at no cost, on Vercel with a TiDB Cloud database. [The deployment guide](docs/DEPLOY.md) has the steps.
The public demo creates its own private password for the demo accounts.

## Going to production

- Set `APP_ENV=production`, `APP_DEBUG=false`, the database connection, `CORS_ALLOWED_ORIGINS`, `FRONTEND_URL` and
  `MEDIA_DISK=s3` (after `composer require league/flysystem-aws-s3-v3`).
- Serve the storefront and the API under one domain with HTTPS, so the session cookie is marked `Secure`. For another domain,
  set `VITE_API_URL` when building and `MEDIA_URL` in the API.
- Keep a copy of `APP_KEY` in a safe place. Without it, the encrypted phones and addresses cannot be read again.
- Send the headers listed in `Frontend/vue-project/vite.config.ts` from the web server too.
- Run `php artisan schedule:run` every minute. It releases the stock of orders that were never paid.
- Implement `App\Domain\Payment\PaymentGateway` for the chosen provider and register it in `OrderServiceProvider`. The sandbox
  gateway refuses to run in production.
- Review the help texts in `Frontend/vue-project/src/config/help.ts` and the policies in `src/views/LegalView.vue`.
- Demo data is loaded only in the `local` and `demo` environments. The first admin is a registered account promoted with
  `php artisan tinker --execute="App\Infrastructure\Persistence\Eloquent\Models\UserModel::where('email', 'owner@example.com')->first()->syncRoles(['admin'])"`.

## Next steps

- Connect a payment provider for Colombia and its webhook
- A second step for the team accounts
- Public deployment

## Credits

Product photos come from the Amazon Berkeley Objects dataset, under the CC BY 4.0 license. The credit has to stay visible: see
[photo credits](docs/PHOTO_CREDITS.md).

## Author

**David Pineda** · [@davidPineda25](https://github.com/davidPineda25)

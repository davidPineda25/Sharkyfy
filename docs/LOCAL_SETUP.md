# Local setup with Laragon and VS Code

Two services run side by side:

| Service | Address |
|---|---|
| Storefront (Vue) | http://localhost:5173 |
| API (Laravel) | http://localhost:8000 |

## 1. Requirements

- MySQL 8 running. In Laragon, **Start All**.
- PHP 8.2 or newer. In Laragon it is chosen in **Menu > PHP > Version**.
- Node 22.12 or newer (`node -v`).

## 2. Start everything

On Windows, double-click `start.cmd`. On macOS and Linux, run `./start.sh`. From a VS Code terminal:

```
cd Frontend/vue-project
npm.cmd run dev
```

On macOS and Linux the last line is `npm run dev`. All of them do the same:

1. Install what is missing. The first run takes a few minutes.
2. Create `Backend/laravel/.env` when it does not exist.
3. Create the `dbecommerce` database, its tables and the demo data.
4. Start Laravel and Vue, and open the store in the browser.

Later runs only check the database and start the services, so existing data is kept. `Ctrl + C` stops both.

## 3. MySQL with a password

The default account is `root` without a password, as Laragon ships it. Any other account goes in `Backend/laravel/.env`:

```
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=dbecommerce
DB_USERNAME=root
DB_PASSWORD=
```

## 4. Start each service separately

This needs one complete start first. Each service uses its own terminal, from the root of the project:

```
cd Backend/laravel
php artisan serve --port=8000
```

```
cd Frontend/vue-project
npm run dev:web
```

## 5. Demo accounts and data

Every account uses the password `sharky123`.

| Email | Role |
|---|---|
| admin@sharkyfy.test | Admin |
| editor@sharkyfy.test | Editor |
| customer@sharkyfy.test | Customer |

- The panel is at http://localhost:5173/panel.
- Coupons: `WELCOME10` (10%, once per customer) and `HOME50` ($50.000 off from $600.000).
- Emails are not sent. They are written to `Backend/laravel/storage/logs/laravel.log`.
- Prices are stored in cents: `5200000` is $52.000.

To erase everything and load the demo data again:

```
cd Backend/laravel
php artisan migrate:fresh --seed
```

## Troubleshooting

| Message | Solution |
|---|---|
| `MySQL is not answering` | Start MySQL. The command waits and continues by itself. |
| `MySQL refused the account` | Correct `DB_USERNAME` and `DB_PASSWORD` in `Backend/laravel/.env`. |
| `PHP was not found` | Laragon is in another folder. Run `$env:LARAGON_ROOT="D:\path\laragon"` in the same terminal and try again. |
| `Another program ... is using port 5173` | Another copy is running. The new one opens on the port shown in the terminal. |
| `ECONNREFUSED 127.0.0.1:8000` | Only the frontend was started with `dev:web`. Use `npm run dev`. |
| The database is not listed in HeidiSQL | Press `F5` in HeidiSQL. |

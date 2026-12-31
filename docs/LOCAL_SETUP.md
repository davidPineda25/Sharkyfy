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

On macOS and Linux the last line is `npm run dev`. `start.cmd` opens the built store, which loads faster, and `npm run dev` the
development version, which follows the changes in the code. Both do the same first:

1. Install what is missing. The first run takes a few minutes.
2. Create `Backend/laravel/.env` when it does not exist.
3. Create the `dbecommerce` database, its tables and the demo data. An older copy receives the new tables and products.
4. Close the copy of the store that was still open, if any.
5. Start Laravel and Vue, and open the store in the browser.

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
| laura@sharkyfy.test, andres@sharkyfy.test, sofia@sharkyfy.test | Customers |

The list is in `Backend/laravel/database/seeders/DemoUserSeeder.php`. In HeidiSQL, the table `users` has the emails and
`model_has_roles` the role of each one. [The security guide](SECURITY.md) has a query that joins them.

- The panel is at http://localhost:5173/panel.
- Coupons: `WELCOME10` (10%, once per customer) and `HOME50` ($50.000 off from $600.000).
- Emails are written to `Backend/laravel/storage/logs/laravel.log` until [a mailbox is connected](#6-send-real-emails).
- Prices are stored in cents: `5200000` is $52.000.

To erase everything and load the demo data again:

```
cd Backend/laravel
php artisan migrate:fresh --seed
```

## 6. Send real emails

The store sends the recovery code, the receipt of an order and the answers from support. With Gmail:

1. Turn on [2-Step Verification](https://myaccount.google.com/security) in the Google account that will send the emails.
2. Create an [app password](https://myaccount.google.com/apppasswords). Google shows 16 letters, once. The normal password does not work.
3. Change these lines of `Backend/laravel/.env`, a file that git ignores. Write the 16 letters without spaces:

```
MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-account@gmail.com
MAIL_PASSWORD=abcdefghijklmnop
MAIL_FROM_ADDRESS="your-account@gmail.com"
```

4. Send a sample. It says whether it was sent, or what Gmail answered:

```
cd Backend/laravel
php artisan store:mail your-account@gmail.com
```

The demo accounts use addresses that do not exist, so sign up with a real one to try **Forgot your password?**. Without a mailbox,
the code is in the last `Subject:` line of the log.

## Troubleshooting

| Message | Solution |
|---|---|
| `MySQL is not answering` | Start MySQL. The command waits and continues by itself. |
| `MySQL refused the account` | Correct `DB_USERNAME` and `DB_PASSWORD` in `Backend/laravel/.env`. |
| `PHP was not found` | Laragon is in another folder. Run `$env:LARAGON_ROOT="D:\path\laragon"` in the same terminal and try again. |
| `Another program ... is using port 5173` | A different program has the port. The store opens on the one shown in the terminal. |
| `encrypted with another APP_KEY` | The database was used by another copy of the project. Copy its `APP_KEY` line into the `.env` of this one, or start over with `php artisan migrate:fresh --seed`, which erases everything. |
| `Username and Password not accepted` | `MAIL_PASSWORD` needs an app password of Google, and `MAIL_USERNAME` the same account that created it. |
| The recovery code does not arrive | Look in spam, then run `php artisan store:mail` with that address. The page does not say whether an email has an account. |
| The browser shows an old design | Run `git pull`, start the store again and press `Ctrl + F5`. |
| `ECONNREFUSED 127.0.0.1:8000` | Only the frontend was started with `dev:web`. Use `npm run dev`. |
| The database is not listed in HeidiSQL | Press `F5` in HeidiSQL. |

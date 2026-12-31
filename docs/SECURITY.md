# Security

What the store protects, where each value lives and how to look at it on a local copy.

## Passwords

They are hashed with bcrypt, which works in one direction only: a login repeats the calculation and compares the result.
The hashes are in the `password` column of `users` and start with `$2y$12$`.

```sql
SELECT id, name, email, password FROM users;
```

A forgotten password on a local copy is replaced, not read:

```
cd Backend/laravel
php artisan tinker --execute="App\Infrastructure\Persistence\Eloquent\Models\UserModel::where('email', 'admin@sharkyfy.test')->first()->update(['password' => 'a-new-password'])"
```

## Sessions

1. A login creates a random token. `personal_access_tokens` stores its SHA-256 hash, never the token.
2. The browser receives the token in the cookie `sharkyfy_session`, encrypted with AES-256-CBC and signed.
3. The cookie is `HttpOnly`, so no script can read it, and `SameSite=Strict`, so other sites cannot use it.
4. It lasts 30 days (`STORE_SESSION_DAYS`). Logging out, changing the password or disabling an account ends it at once.

To see the cookie, press `F12` in the browser and open **Application > Cookies > http://localhost:5173**. To see the open sessions:

```sql
SELECT u.email, t.token AS token_hash, t.last_used_at, t.expires_at
FROM personal_access_tokens t JOIN users u ON u.id = t.tokenable_id
ORDER BY t.id DESC;
```

## Password recovery

1. **Forgot your password?** sends a code of six digits to the email of the account. It works once, for 10 minutes.
2. `password_reset_tokens` keeps an HMAC of the code made with `APP_KEY`, never the code, and counts the attempts. The fifth wrong
   one cancels it.
3. An email can ask for five codes per hour. The answer never says whether it has an account.
4. The new password closes every open session.

```sql
SELECT email, token AS code_hash, attempts, created_at FROM password_reset_tokens;
```

## Why not JWT

A JWT is signed, not encrypted: anyone who holds one can read its content. It also stays valid until it expires, so ending a
session early needs a list of revoked tokens in the database, which is what these tokens already are. JWT pays off when several
independent services must check a session without a shared database. This store has one API.

## Phones and addresses

`users.phone`, the recipient, phone and lines of `addresses`, and `orders.shipping_address` are encrypted with `APP_KEY`. HeidiSQL
shows them as a long text that starts with `eyJpdiI6`. The application reads them back:

```
cd Backend/laravel
php artisan tinker --execute="dump(App\Infrastructure\Persistence\Eloquent\Models\AddressModel::first()->only('recipient', 'phone', 'line1'))"
```

Names, emails, cities and support messages are not encrypted, because the panel searches and lists them.

## The key

`APP_KEY` is in `Backend/laravel/.env`, a file that git ignores. It is created once, on the first start.

- It must never be shared or uploaded.
- Changing it closes every session and leaves the encrypted data unreadable, so it needs a backup outside the server.
- A second copy of the project that uses the same database needs the same `APP_KEY`.

## Accounts and roles

```sql
SELECT u.name, u.email, r.name AS role, u.is_active
FROM users u
JOIN model_has_roles m ON m.model_id = u.id
JOIN roles r ON r.id = m.role_id
ORDER BY r.name, u.email;
```

| Role | Can |
|---|---|
| admin | Everything, including refunds, coupons and users |
| editor | Catalog, stock, reviews and support, and see the orders |
| customer | Shop, and see only its own account |

The demo accounts exist only in the `local` and `demo` environments. The second one is for a [public demo](DEPLOY.md), and it
refuses to load them with the password of the documentation.

## Limits

- The Content Security Policy is sent by the built store (`start.cmd`). A public web server has to send the headers of
  `Frontend/vue-project/vite.config.ts` too. `vercel.json` already has them.
- There is no second step at login yet.

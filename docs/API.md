# API

Base URL: `/api/v1`. Send `Accept: application/json`. Logging in returns the session as an encrypted cookie, `sharkyfy_session`,
and the browser sends it back by itself. A program can keep it with a cookie jar: `curl -c jar -b jar ...`.
Answers come as `{ "data": ... }`. Lists add `meta` (`total`, `page`, `per_page`, `last_page`). Errors come as
`{ "message": "...", "errors": { "field": ["..."] } }`. All amounts are in cents.

| Method and path | Who | What |
|---|---|---|
| GET `/categories` | anyone | Active categories |
| GET `/products` | anyone | `search`, `category`, `min_cents`, `max_cents`, `in_stock`, `featured`, `department`, `on_sale`, `min_rating`, `slugs`, `sort` (`featured`, `newest`, `best_selling`, `price_asc`, `price_desc`, `rating`), `page`, `per_page` |
| GET `/store` | anyone | Shipping prices and the welcome coupon |
| GET `/products/{slug}` | anyone | Product with variants and images |
| GET `/products/{slug}/reviews` | anyone | Visible reviews |
| POST `/cart/quote` | anyone | Current prices, shipping and stock problems for `items[]`, with an optional `coupon` |
| POST `/orders/track` | anyone | Progress of an order, from its `number` and `email` |
| POST `/support/tickets` | anyone | Starts a conversation with support |
| POST `/newsletter` | anyone | Subscribes an `email` |
| POST `/auth/register`, `/auth/login` | anyone | Opens a session and sets its cookie |
| POST `/auth/recovery-code` | anyone | Emails a code of six digits. Answers the same when the `email` has no account |
| POST `/auth/recover` | anyone | Changes the password with `email`, `code` and `password`, and opens a session |
| POST `/auth/logout` | signed in | Ends this session |
| GET, PUT `/me` and PUT `/me/password` | signed in | Profile |
| GET, POST `/addresses` and PUT, DELETE `/addresses/{id}` | signed in | Own addresses |
| POST `/products/{slug}/reviews`, DELETE `/reviews/{id}` | signed in | Own review |
| GET, POST `/orders` and GET `/orders/{number}` | signed in | Own orders. POST reserves stock and accepts a `coupon` |
| POST `/orders/{number}/pay`, `/orders/{number}/cancel` | signed in | Own unpaid order |
| GET, POST `/wishlist` and DELETE `/wishlist/{slug}` | signed in | Saved products. POST adds `slugs[]` |
| GET `/support/tickets`, `/support/tickets/{number}` and POST `.../messages` | signed in | Own conversations |
| GET `/admin/dashboard` | `panel.view` | Last 14 days |
| `/admin/products`, `/admin/categories` | `catalog.manage` | Create, edit, delete, upload photos |
| `/admin/inventory`, `/admin/inventory/{variant}/movements` | `stock.manage` | Stock and its history |
| GET `/admin/orders`, `/admin/orders/{number}` | `orders.view` | All orders |
| PUT `/admin/orders/{number}/status`, POST `.../cancel` | `orders.manage` | Move forward or cancel |
| POST `/admin/orders/{number}/refund` | `payments.refund` | Refund |
| GET `/admin/payments` | `payments.view` | All payment attempts |
| GET `/admin/reviews`, PUT `/admin/reviews/{id}/visibility` | `reviews.moderate` | Hide or show |
| `/admin/coupons` | `coupons.manage` | Create, edit, delete |
| `/admin/support/tickets`, POST `.../{number}/messages`, POST `.../{number}/close` | `support.manage` | Answer and close conversations |
| GET `/admin/users`, PUT `/admin/users/{id}/access` | `users.manage` | Role and access |
| POST `/host/prepare`, GET `/host/release-unpaid` | `CRON_SECRET` as bearer token | Tasks of a host without a terminal |

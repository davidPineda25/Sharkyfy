# API

Base URL: `/api/v1`. Send `Accept: application/json` and, where a login is needed, `Authorization: Bearer <token>`.
Answers come as `{ "data": ... }`. Lists add `meta` (`total`, `page`, `per_page`, `last_page`). Errors come as
`{ "message": "...", "errors": { "field": ["..."] } }`. All amounts are in cents.

| Method and path | Who | What |
|---|---|---|
| GET `/categories` | anyone | Active categories |
| GET `/products` | anyone | `search`, `category`, `min_cents`, `max_cents`, `in_stock`, `featured`, `sort`, `page`, `per_page` |
| GET `/products/{slug}` | anyone | Product with variants and images |
| GET `/products/{slug}/reviews` | anyone | Visible reviews |
| POST `/cart/quote` | anyone | Current prices, shipping and stock problems for `items[]` |
| POST `/auth/register`, `/auth/login` | anyone | Returns a token |
| POST `/auth/logout` | signed in | Ends this session |
| GET, PUT `/me` and PUT `/me/password` | signed in | Profile |
| GET, POST `/addresses` and PUT, DELETE `/addresses/{id}` | signed in | Own addresses |
| POST `/products/{slug}/reviews`, DELETE `/reviews/{id}` | signed in | Own review |
| GET, POST `/orders` and GET `/orders/{number}` | signed in | Own orders. POST reserves stock |
| POST `/orders/{number}/pay`, `/orders/{number}/cancel` | signed in | Own unpaid order |
| GET `/admin/dashboard` | `panel.view` | Last 14 days |
| `/admin/products`, `/admin/categories` | `catalog.manage` | Create, edit, delete, upload photos |
| `/admin/inventory`, `/admin/inventory/{variant}/movements` | `stock.manage` | Stock and its history |
| GET `/admin/orders`, `/admin/orders/{number}` | `orders.view` | All orders |
| PUT `/admin/orders/{number}/status`, POST `.../cancel` | `orders.manage` | Move forward or cancel |
| POST `/admin/orders/{number}/refund` | `payments.refund` | Refund |
| GET `/admin/payments` | `payments.view` | All payment attempts |
| GET `/admin/reviews`, PUT `/admin/reviews/{id}/visibility` | `reviews.moderate` | Hide or show |
| GET `/admin/users`, PUT `/admin/users/{id}/access` | `users.manage` | Role and access |

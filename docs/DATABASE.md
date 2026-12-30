# Database

```mermaid
erDiagram
  users ||--o{ addresses : saves
  users ||--o{ orders : places
  users ||--o{ reviews : writes
  products }o--o{ categories : "category_product"
  products ||--|{ product_variants : "sold as"
  products ||--o{ product_images : shows
  products ||--o{ reviews : receives
  product_variants ||--o{ stock_movements : "changes through"
  addresses |o--o{ orders : "ships to"
  orders ||--|{ order_items : contains
  order_items }o--|| product_variants : "refers to"
  orders ||--o{ payments : "paid by"
  orders ||--o{ order_status_changes : tracks
  users }o--o{ products : "wishlist_items"
  users |o--o{ support_tickets : opens
  orders |o--o{ support_tickets : "is about"
  support_tickets ||--|{ support_messages : contains
```

`coupons` and `newsletter_subscribers` stand alone: an order copies the coupon code and the discount.

Roles and permissions use the Spatie tables (`roles`, `permissions`, `model_has_roles`...).

## What changed from the first models

| Problem | Effect | Now |
|---|---|---|
| `$table = ['product']` (an array) in 8 models | Every query crashed | `$table = 'products'` |
| The store tables were created inside `create_jobs_table`, in place of Laravel's queue tables | Hard to find, and queues had no tables | One migration per area, and `create_jobs_table` creates the queue tables again |
| `user_models` was an empty extra table | Never used | Removed |
| `ProductModels::categorys()` had its two pivot keys swapped | A product returned the wrong categories | Keys in the right order, covered by a test |
| `OrderDetailsModels::order()` pointed to products | An item could not find its order | Points to `orders` |
| Payment belonged to an order detail | An order with 3 products needed 3 payments | Payment belongs to the order, with one row per attempt |
| `OrderModels` had no relation to its customer or address, although the table had both columns | No purchase history or shipping from the code | Both relations, plus a copy of the address |
| `AddressModels::orders()` used `idOrder` | Wrong results | Uses `address_id` |
| `RoleModel` lived in `RoleModels.php` | The class could not be loaded | Removed: Spatie manages roles |
| `App\Models\User` and `UserModels` both existed | Two different user tables | One `UserModel` on `users` |

The new tables replace the first ones and follow the Laravel convention, English plurals in snake_case:

| Before | Now |
|---|---|
| `user` | `users` |
| `role` | `roles` (Spatie) |
| `category` | `categories` |
| `product` | `products` and `product_variants` |
| `productCategory` | `category_product` |
| `adress` | `addresses` |
| `order` | `orders` |
| `orderDetail` | `order_items` |
| `payment` | `payments` |
| `comments` | `reviews` |

## Decisions

- **Price and stock live in `product_variants`.** A product without options has one variant, so carts and orders always work the same way.
- **Money is an integer in cents.** Decimals lose precision when added up.
- **Orders copy the name, price and address.** Editing the catalog never changes a past purchase.
- **Products are soft-deleted.** The database refuses to erase one that was sold.
- **Stock only changes through `stock_movements`,** which records who, why and for which order.
- **A sale price is a fact, not a flag.** `product_variants.compare_at_cents` keeps the previous price, and the store shows a discount only when it is higher.
- **A photo can belong to a color** (`product_images.color_name`), so the gallery follows the color the shopper picks.
- **One review per customer and product.** A second one replaces the first.

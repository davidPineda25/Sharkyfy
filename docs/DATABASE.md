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
```

Roles and permissions use the Spatie tables (`roles`, `permissions`, `model_has_roles`...).

## What was wrong in the first models

| Problem | Effect | Now |
|---|---|---|
| `$table = ['product']` (an array) in 8 models | Every query crashed | `$table = 'products'` |
| No migrations for the store tables, only an empty `user_models` | The tables did not exist | Six migrations with foreign keys and indexes |
| `ProductModels::categorys()` had its two pivot keys swapped | A product returned the wrong categories | Keys in the right order, covered by a test |
| `OrderDetailsModels::order()` pointed to products | An item could not find its order | Points to `orders` |
| Payment belonged to an order detail | An order with 3 products needed 3 payments | Payment belongs to the order, with one row per attempt |
| Orders had no customer or address | No purchase history or shipping | `user_id`, `address_id` and a copy of the address |
| `AddressModels::orders()` used `idOrder` | Wrong results | Uses `address_id` |
| `RoleModel` lived in `RoleModels.php` | The class could not be loaded | Removed: Spatie manages roles |
| `App\Models\User` and `UserModels` both existed | Two different user tables | One `UserModel` on `users` |

Table names changed to English plurals in snake_case, the Laravel convention (`adress` is now `addresses`, `coments` is `reviews`, `orderDetail` is `order_items`).

## Decisions

- **Price and stock live in `product_variants`.** A product without options has one variant, so carts and orders always work the same way.
- **Money is an integer in cents.** Decimals lose precision when added up.
- **Orders copy the name, price and address.** Editing the catalog never changes a past purchase.
- **Products are soft-deleted.** The database refuses to erase one that was sold.
- **Stock only changes through `stock_movements`,** which records who, why and for which order.
- **One review per customer and product.** A second one replaces the first.

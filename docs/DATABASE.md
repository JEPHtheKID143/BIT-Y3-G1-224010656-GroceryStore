# Database design

```
users 1 ───────< orders 1 ───────< order_items >─────── 1 products
(user_id)        (customer_id FK)    (order_id FK)        (product_id FK)
```

* A user (customer) places **many** orders; an order belongs to **one** user.
* An order has **many** lines; a product can appear in **many** lines → `order_items` resolves the many-to-many
  relationship between `orders` and `products`.

## Tables

| Table | Column | Type | Notes |
|---|---|---|---|
| **users** | user_id | INT UNSIGNED AI **PK** | |
| | username | VARCHAR(30) UNIQUE | |
| | email | VARCHAR(120) UNIQUE | |
| | password_hash | VARCHAR(255) | `password_hash()` output (bcrypt) |
| | role | ENUM('customer','admin') | default customer |
| | created_at | TIMESTAMP | |
| **products** | product_id | INT UNSIGNED AI **PK** | |
| | name, category | VARCHAR | |
| | price | DECIMAL(10,2) | CHECK > 0 |
| | stock | INT UNSIGNED | default 0 |
| | unit | VARCHAR(20) | kg, litre, piece, pack … |
| **orders** | order_id | INT UNSIGNED AI **PK** | |
| | customer_id | INT UNSIGNED **FK → users.user_id** | `ON DELETE RESTRICT` |
| | order_date | TIMESTAMP | |
| | total | DECIMAL(12,2) | kept equal to the sum of its lines |
| | delivery_address | VARCHAR(255) | |
| | status | ENUM('Pending','Processing','Delivered','Cancelled') | |
| **order_items** | item_id | INT UNSIGNED AI **PK** | |
| | order_id | INT UNSIGNED **FK → orders.order_id** | `ON DELETE CASCADE` |
| | product_id | INT UNSIGNED **FK → products.product_id** | `ON DELETE RESTRICT` |
| | quantity | INT UNSIGNED | CHECK > 0 |
| | unit_price | DECIMAL(10,2) | price **at purchase time** |
| | | UNIQUE (order_id, product_id) | one line per product per order |

## Normalisation (3NF)

* **1NF** – every column holds a single atomic value; no repeating groups (order lines are rows, not columns).
* **2NF** – every non-key column depends on the whole key. `order_items` has a surrogate key `item_id`; the unique
  pair (order_id, product_id) determines quantity and unit_price.
* **3NF** – no non-key column depends on another non-key column: customer details live only in `users`, product
  details only in `products`; an order stores the customer's id, never the customer's name/email.

Two deliberate, documented choices:
1. `order_items.unit_price` copies the product's price at purchase time. It is *historical data*, not a duplicate:
   if the admin changes the price tomorrow, yesterday's orders must not change.
2. `orders.total` is a stored snapshot kept in sync by `OrderService` (recalculated after each line change). It could
   be computed with `SUM(quantity * unit_price)`; it is stored so order lists and reports stay fast.

`products.category` is a plain text attribute (the assignment fixes the project at four entities); no other column
depends on it, so 3NF still holds. A larger version would move it to a `categories` table.

## Referential actions

| FK | Rule | Effect in the app |
|---|---|---|
| orders.customer_id → users | RESTRICT | a user who has orders cannot be deleted (friendly message) |
| order_items.order_id → orders | CASCADE | deleting an order deletes its lines |
| order_items.product_id → products | RESTRICT | a product that appears in orders cannot be deleted; set stock to 0 instead |

## Setup

`database/schema.sql` drops/creates the four tables (and the `grocery_store` database); `database/seed.sql`
adds 3 users, 20 products, 4 orders (one per status) and 9 order lines whose totals match their lines.

# Architecture

```
Browser
  │  HTTP request
  ▼
public/index.php  (front controller: error handler, security headers, session, route table)
  │
  ▼
Controller        validates the HTTP side: verb, login/role, CSRF, reads $_GET/$_POST
  │
  ▼
Service           business rules + transactions  (OrderService, CartService, Validator)
  │
  ▼
Model             the ONLY place with SQL  (User, Product, Order, OrderItem) — PDO prepared statements
  │
  ▼
MySQL (InnoDB)    users · products · orders · order_items
  │
  ▼  rows
View              HTML templates, every value escaped with View::e()  →  response to the browser
```

**Layer rules** (same as SPMS Day 8): views contain no SQL; models contain no HTML; controllers only coordinate;
validators can be called on their own.

**Sync + async paths.** Every action works as a normal form POST + redirect (Post/Redirect/Get). JavaScript
(`public/assets/js`) upgrades some of them to Fetch calls against the JSON API without changing the server rules.

**Why `OrderService`?** Checkout, cancel, delete and order-line edits touch several tables and stock counts. Each
public method runs in a single transaction, so a failure rolls everything back (no half-created orders, no lost stock).
Stock is taken with `UPDATE products SET stock = stock - :q WHERE product_id = :id AND stock >= :q`, which is atomic
and prevents overselling even with two customers ordering at the same moment.

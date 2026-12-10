# FreshCart — Online Grocery Store System

| | |
|---|---|
| **Student** | IGISUBIZO JOSEPH |
| **Reg. No.** | 224010656 |
| **Project #** | 26 (Group 1) — *Online Grocery Store System* |
| **Scope** | Customers order groceries; admin manages products. |
| **Repo name** | `BIT-Y3-G1-224010656-GroceryStore` |

Built with **vanilla PHP 8 + MySQL (PDO) + HTML5/CSS3 + JavaScript** only — no frameworks — following the
Day 1 → Day 10 SPMS tutorial series (static pages → JS → PHP → database → CRUD → MVC → async/JSON → security & docs).

---

## 1. Features

**Customer**
- Register / log in (passwords hashed with `password_hash`)
- Browse products, **live search + category filter** (Fetch → JSON API; works without JS too)
- Shopping cart (session) with **async "Add to cart"**, quantity update/remove
- Checkout with delivery address → creates an order, **reserves stock atomically**
- "My orders": see own orders and their lines, cancel a *Pending* order (stock returns)

**Admin**
- Dashboard (stats from SQL, refreshed through `/api/dashboard`), low-stock list
- Products: create / edit / delete, upload product photos (JPG/PNG/WEBP up to 3 MB), and display product photography
- Orders: view all, filter by status, change status (rule-checked), edit address,
  add / change / remove order lines, delete order
- Users: create / edit (role, optional new password) / delete

- Product images: existing seeded products include photo URLs; admins can upload and replace product images from the product form.
- Homepage hero: grocery-store photographic banner.
- Orders: customers and admins can download order receipts; invoices and receipts are generated as PDF files from the order details. Customers can only access their own documents.

## 2. Entities (4, 3NF) — full CRUD on all four

| Table | Key attributes |
|---|---|
| `users` | user_id (PK), username (UNIQUE), email (UNIQUE), password_hash, role, created_at |
| `products` | product_id (PK), name, category, price, stock, unit, image_path |
| `orders` | order_id (PK), customer_id (FK→users), order_date, total, delivery_address, status |
| `order_items` | item_id (PK), order_id (FK), product_id (FK), quantity, unit_price |

Details, ER diagram and normalisation notes: [`docs/DATABASE.md`](docs/DATABASE.md).

## 3. Requirements

- PHP **8.1+** with `pdo_mysql`, `mbstring` and `fileinfo` enabled (XAMPP / WAMP / Laragon / Linux all fine)
- MySQL 5.7+ or MariaDB 10.3+

## 4. Setup (5 minutes)

### Option A — XAMPP, open at `http://localhost/BIT-Y3-G1-224010656-GroceryStore/` (easiest, no cmd)

1. Install **XAMPP**. In the XAMPP Control Panel click **Start** next to **Apache** and **MySQL** (both turn green).
2. Copy the whole project folder `BIT-Y3-G1-224010656-GroceryStore` into **`C:\xampp\htdocs\`**
   (so that `C:\xampp\htdocs\BIT-Y3-G1-224010656-GroceryStore\public` exists).
3. Open **http://localhost/BIT-Y3-G1-224010656-GroceryStore/install.php** and click
   **Install database and demo products**. This creates the database, the 4 tables and loads 20 products,
   3 users and 4 orders. You are taken to the product list.
4. Use the shop at **http://localhost/BIT-Y3-G1-224010656-GroceryStore/** and log in as `admin` / `Admin@123`.

If you already have a populated database from an earlier project version, do not run the installer again. Instead, open phpMyAdmin, select `grocery_store`, choose Import, and import `database/migration_add_product_images.sql` once. This adds the image column without deleting your products or orders.

The installer only works from your own computer and locks itself once the shop has data.
If you prefer phpMyAdmin: import `database/schema.sql`, then `database/seed.sql`.

### Option B — PHP built-in server (needs a terminal)

```bash
# 1) database: use Option A step 3 (/install.php), or import the two .sql files in phpMyAdmin / mysql client
# 2) (only if your MySQL password is not empty)  cp .env.example .env   and edit it
# 3) run from the folder that contains public/ and src/:
php -S localhost:8000 -t public public/index.php        # XAMPP: C:\xampp\php\php.exe -S localhost:8000 -t public public/index.php
#    open http://localhost:8000
```

Never open a `.php` file by double-clicking it.

### Database credentials (`.env`)

| Variable | Default | Meaning |
|---|---|---|
| `DB_HOST` | `127.0.0.1` | MySQL host |
| `DB_PORT` | `3306` | MySQL port |
| `DB_NAME` | `grocery_store` | database created by `schema.sql` |
| `DB_USER` | `root` | MySQL user |
| `DB_PASS` | *(empty)* | MySQL password |

### Demo accounts (from `seed.sql`)

| Role | Username | Password |
|---|---|---|
| Admin | `admin` | `Admin@123` |
| Customer | `alice_m` | `Customer@123` |
| Customer | `eric_k` | `Customer@123` |

## 5. Routes

URLs follow the SPMS naming style. **POST-only** routes redirect (303) on GET and require a CSRF token.

| Route | Method | Who | Purpose |
|---|---|---|---|
| `/` | GET | all | Home, categories, newest products |
| `/products.php` | GET | all | List + search (`?q=&category=`) |
| `/product-show.php?id=` | GET | all | Product detail |
| `/product-form.php[?id=]` | GET | admin | New / edit form |
| `/product-save.php` | POST | admin | Create / update |
| `/product-delete.php` | POST | admin | Delete |
| `/cart.php` | GET | all | View cart |
| `/cart-add.php`, `/cart-update.php`, `/cart-remove.php` | POST | all | Cart actions |
| `/checkout.php` | GET | logged in | Checkout form |
| `/checkout-place.php` | POST | logged in | Create order |
| `/orders.php[?status=]` | GET | logged in | My orders (customer) / all orders (admin) |
| `/order-show.php?id=` | GET | owner / admin | Order + lines |
| `/order-receipt.php?id=&type=receipt\|invoice` | GET | owner / admin | Download order receipt or invoice as PDF |
| `/order-cancel.php` | POST | owner / admin | Cancel a Pending order |
| `/order-status.php` | POST | admin | Change status |
| `/order-address.php` | POST | admin | Edit delivery address |
| `/order-delete.php` | POST | admin | Delete order |
| `/order-item-add.php`, `/order-item-update.php`, `/order-item-remove.php` | POST | admin | Order-line CRUD (Pending only) |
| `/register.php` → `/process-registration.php` | GET → POST | guest | Sign up |
| `/login.php` → `/process-login.php` | GET → POST | guest | Log in |
| `/logout.php` | POST | logged in | Log out |
| `/users.php`, `/user-form.php`, `/user-save.php`, `/user-delete.php` | GET/POST | admin | Users CRUD |
| `/dashboard.php` | GET | admin | Statistics |
| `/install.php` → `/install-run.php` | GET → POST | localhost only | One-click database installer (locked once data exists) |
| `/api/products` | GET | all | JSON product search |
| `/api/products/delete` | POST | admin | JSON delete |
| `/api/cart/add` | POST | all | JSON add to cart |
| `/api/dashboard` | GET | admin | JSON statistics |

JSON contract: [`docs/API.md`](docs/API.md).

## 6. Project structure

```
BIT-Y3-G1-224010656-GroceryStore/
├── public/                    <- web root
│   ├── index.php              front controller + route table
│   ├── .htaccess              sends non-file requests to index.php
│   └── assets/css, assets/js  (api.js, app.js, validation.js, products-live.js, dashboard.js)
├── src/
│   ├── Config/Database.php    PDO (prepared statements, exceptions)
│   ├── Controllers/           Home, Auth, Product, Cart, Order, User, Dashboard + Api/
│   ├── Services/              Validator, CartService, OrderService (business rules + transactions)
│   ├── Models/                User, Product, Order, OrderItem (all SQL lives here)
│   ├── Support/               View, Flash, Csrf, Auth, Session, Security, ErrorHandler, Logger, ...
│   └── Views/                 layouts, partials, one folder per feature
├── database/                  schema.sql, seed.sql
├── docs/                      ARCHITECTURE, DATABASE, API, SECURITY, SUBMISSION
├── tests/                     run_tests.py (optional automated suite), evidence/
├── logs/                      app.log (git-ignored)
├── .htaccess                  lets the site open at localhost/<folder-name>/
├── README.md  TEST_PLAN.md  DEMO_SCRIPT.md  .env.example
```

## 7. Security summary (details in [`docs/SECURITY.md`](docs/SECURITY.md))

`password_hash()/password_verify()` · prepared statements with `EMULATE_PREPARES=false` ·
`htmlspecialchars` on all output · server-side validation (browser validation is only a convenience) ·
CSRF token on every form and every API write · POST-only mutations + Post/Redirect/Get ·
role checks (customer vs admin) and ownership checks on orders · `session_regenerate_id` on login ·
HttpOnly + SameSite session cookie · Content-Security-Policy (no inline JS/CSS) ·
errors logged to `logs/app.log`, never shown to visitors.

## 8. Testing & evidence

- **Manual test plan (≥10 cases, happy + failure paths):** [`TEST_PLAN.md`](TEST_PLAN.md) — 30 cases.
- **Automated suite:** `python3 tests/run_tests.py` (needs `pip install requests`; run it on a freshly seeded
  database while the server is running). It performs 81 checks mapped to the test plan.
  The last captured run is in [`tests/evidence/automated-run.txt`](tests/evidence/automated-run.txt):
  **81 passed, 0 failed.**
  > That captured run used a SQLite stand-in for MySQL (same tables/seed data) because no MySQL server was
  > available in the build environment. Re-run it against your own MySQL install and replace the evidence file
  > with your output, and add your screenshots of the manual tests to `tests/evidence/`.
- **Demo:** 2–3 minute walkthrough script in [`DEMO_SCRIPT.md`](DEMO_SCRIPT.md).

## 9. Marking-rubric checklist

| Criterion | Where |
|---|---|
| Database design (4 entities, PK/FK, 3NF) – 20% | `database/schema.sql`, `docs/DATABASE.md` |
| PHP server-side logic + prepared statements – 20% | `src/Models`, `src/Services`, `src/Controllers` |
| Front-end (HTML/CSS/JS, responsive, validation) – 15% | `src/Views`, `public/assets` |
| Async feature (Fetch/JSON API) – 10% | live search, async add-to-cart, async delete, dashboard refresh |
| Security (XSS, CSRF, validation, session) – 10% | `src/Support`, `docs/SECURITY.md` |
| Working CRUD for all 4 entities – 15% | users, products, orders, order_items (see §1) |
| Documentation, GitHub, demo, tests – 10% | README, TEST_PLAN, DEMO_SCRIPT, docs/, tests/ |

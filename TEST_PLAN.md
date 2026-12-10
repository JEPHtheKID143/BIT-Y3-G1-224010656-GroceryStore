# Test Plan — FreshCart Online Grocery Store

**Student:** IGISUBIZO JOSEPH · **Reg. No.:** 224010656  
**Environment:** PHP 8.1+, MySQL/MariaDB, browser (Chrome/Firefox). Start from a freshly seeded database
(`schema.sql` then `seed.sql`) and run `php -S 0.0.0.0:8000 -t public public/index.php`.  
**Accounts:** admin / `Admin@123` · alice_m / `Customer@123` · eric_k / `Customer@123`

Fill the **Result** column while you test (✔ / ✘) and keep screenshots in `tests/evidence/`.
The **Auto** column shows which check in `tests/run_tests.py` covers the same case.

| # | Type | Feature | Steps | Expected result | Auto | Result |
|---|---|---|---|---|---|---|
| 1 | Happy | Browse & search | Open `/products.php`, type `milk` in the search box | Grid refreshes without reload to 1 card ("Fresh Milk"); counter says 1; Network tab shows `/api/products?q=milk` | T03, T05 | |
| 2 | Happy | Category filter | Choose category *Fruits* | 3 products (Bananas, Avocado, Pineapple) | T04 | |
| 3 | Happy | Registration | `/register.php` → username `new_user1`, a valid email, password `Passw0rd1` twice | Account created, logged in as `new_user1 (customer)` | T08 | |
| 4 | Failure | Registration validation | Username `ab`, email `abc`, password `short`, confirm different | Browser shows "Please fix the highlighted fields"; if the browser check is bypassed the server returns the same errors | T10, T11 | |
| 5 | Failure | Duplicate account | Register again with username `alice_m` | "That username is already taken." | T09 | |
| 6 | Failure | Role injection | In DevTools add `role=admin` to the register form and submit | New user is still a **customer** | T08 | |
| 7 | Happy | Login | Log in as `alice_m` / `Customer@123` (also try her email) | "Welcome back, alice_m!" | T15, T16 | |
| 8 | Failure | Bad login | `admin` + wrong password; then unknown user | Same message both times: "Invalid username or password." (no hint which part was wrong) | T12, T13 | |
| 9 | Failure | SQL injection | Login with username `' OR 1=1 --` | Login fails normally; no SQL error | T14, T73 | |
| 10 | Happy | Add to cart (async) | As customer click **Add to cart** on Rice | Cart badge increases without page reload; message "Added to your cart." | T24 | |
| 11 | Failure | Stock limits | Open Sugar (stock 0) — button disabled; try the API with quantity 500 | Out-of-stock cannot be added; quantity above stock returns an error | T25, T26 | |
| 12 | Happy | Update/remove cart | `/cart.php` → change quantity, click Update; click Remove | Totals update; line disappears | T23 | |
| 13 | Failure | Checkout validation | `/checkout.php` with address `short` | "Delivery address must be 10–255 characters."; no order created | T28 | |
| 14 | Happy | Place order | Valid address → **Place order** | Order page shows status *Pending* and correct total; cart empty; product stock reduced | T29–T32 | |
| 15 | Failure | Order privacy | While logged in as `eric_k`, open `/order-show.php?id=<alice's order id>` | 404 page — customers cannot see other customers' orders | T33, T34 | |
| 16 | Happy | Cancel order | As the owner, **Cancel order** on a Pending order | Status *Cancelled*; product stock restored | T35, T36 | |
| 17 | Failure | Access control | As customer open `/dashboard.php`, `/users.php`, `/product-form.php`; as guest open `/orders.php` | Customer: "Access denied" (403). Guest: redirected to login | T20–T22 | |
| 18 | Happy | Product CRUD | As admin: **+ New product** (valid data) → edit its price → delete it | Appears in list; edit saved; delete shows "Product deleted." | T40, T41, T43 | |
| 19 | Failure | Product validation + FK | New product with price `-5` / stock `abc`; then delete *Rice* (used in orders) | Validation errors listed, form keeps typed values; delete refused with a friendly message, product kept | T39, T44 | |
| 20 | Happy | Order status & lines | Admin opens a Pending order: change a line's quantity, add a line, change status to *Processing* | Total recalculates, stock adjusts, status changes; lines now locked | T45–T47, T50, T51 | |
| 21 | Failure | Status rules | Try Pending → Delivered (select list only offers legal moves; forge it with DevTools) | Server rejects: "An order cannot go from Pending to Delivered."; Delivered orders are final | T49, T52 | |
| 22 | Happy | Users CRUD | Admin: create a user, edit role, delete it | Each action shows a success message | T57, T58, T63 | |
| 23 | Failure | Self-protection / FK | Admin tries to delete or demote own account; delete `alice_m` (has orders) | All refused with an explanatory message | T60–T62 | |
| 24 | Failure | CSRF | In DevTools delete the hidden `_csrf` input of any form (e.g. Delete product) and submit | **419 "Session expired"**, nothing changed | T17, T18, T27, T67 | |
| 25 | Failure | POST-only | Type `/product-delete.php?id=1` in the address bar | Redirected (303) to `/products.php`; product 1 still exists | T19 | |
| 26 | Failure | XSS | Admin creates a product named `<script>alert(1)</script>` | Name is shown as literal text on every page; no alert appears | T42 | |
| 27 | Happy | JSON API | Open `/api/products?q=rice` in a tab; as admin open `/api/dashboard` | JSON envelope `{"ok":true,"data":{…}}`; dashboard JSON for admin only (401/403 otherwise) | T05, T64–T66 | |
| 28 | Failure | API errors | `/api/products` renamed in DevTools fetch, or POST `/api/products/delete` with `{}` | UI shows the error text in the status line; API returns 422/419/405 as documented | T67–T70 | |
| 29 | Failure | Safe errors + log | Temporarily set a wrong `DB_NAME` in `.env`, reload any page | Visitor sees only "Something went wrong"; one line with the real error appears in `logs/app.log` | manual | |
| 30 | Happy | Responsive | Resize browser to ~390 px wide | Menu wraps, cards stack in one column, nothing overflows horizontally | manual | |

**Summary line to paste in your report:** `___ / 30 manual cases passed.`  
Automated suite (optional): `python3 tests/run_tests.py` → see `tests/evidence/automated-run.txt` (81/81 passed on the build run).


## Additional checks for product photos and PDF documents

| ID | Test | Expected result |
|---|---|---|
| IMG-01 | Open product catalogue and use live search | Each product card shows a product photo, including after filtering. |
| IMG-02 | Admin creates a product and uploads a valid JPG/PNG/WEBP under 3 MB | Product saves and its photo appears in the catalogue and detail page. |
| IMG-03 | Admin uploads a file over 3 MB or a non-image file | Save is rejected with a validation message; no executable file is accepted. |
| IMG-04 | Admin edits a product without choosing a new photo | Existing photo is retained. |
| DOC-01 | Customer opens their own order and downloads receipt/invoice | A valid PDF downloads with the order, customer, line items and total. |
| DOC-02 | Customer attempts to download another customer's order document | Access is denied (404). |
| DOC-03 | Admin downloads any order document | PDF downloads successfully. |

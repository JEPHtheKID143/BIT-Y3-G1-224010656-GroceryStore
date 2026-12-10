# Submission checklist

**Repository name:** `BIT-Y3-G1-224010656-GroceryStore`  
**Collaborator to add:** `bemmy2005`

```bash
cd BIT-Y3-G1-224010656-GroceryStore
git init
git add .
git commit -m "Online Grocery Store System - final submission"
git branch -M main
git remote add origin https://github.com/<your-github-username>/BIT-Y3-G1-224010656-GroceryStore.git
git push -u origin main
```
Then on GitHub: *Settings → Collaborators → Add people → `bemmy2005`*.

## Paste-ready LMS summary

> **Project 26 – Online Grocery Store System (IGISUBIZO JOSEPH, 224010656).**
> Customers register, browse/search products, fill a cart and place orders; the admin manages products, orders
> (status workflow, order lines) and users. Vanilla PHP 8 (MVC: controllers → services → models → views), MySQL with
> PDO prepared statements, 4 tables in 3NF (users, products, orders, order_items) with PK/FK. JSON API
> (`/api/products`, `/api/cart/add`, `/api/products/delete`, `/api/dashboard`) powers live search, async add-to-cart,
> async delete and a dashboard. Security: password_hash, CSRF tokens, htmlspecialchars, server-side validation,
> POST-only mutations, role/ownership checks, CSP. Full CRUD on all four entities. Includes schema.sql, seed.sql,
> README, 30-case test plan, automated test suite and demo script.
> Repo: https://github.com/<your-github-username>/BIT-Y3-G1-224010656-GroceryStore

## Before you submit — tick each box

- [ ] Ran `schema.sql` + `seed.sql` on **your** MySQL and the site works at `http://localhost:8000`
- [ ] Walked through `TEST_PLAN.md`, filled the Result column, saved screenshots in `tests/evidence/`
- [ ] (Optional) `python3 tests/run_tests.py` on your MySQL; replaced `tests/evidence/automated-run.txt`
- [ ] Recorded the 2–3 min demo using `DEMO_SCRIPT.md` (or be ready for a live demo)
- [ ] Repo created with the exact name above, `bemmy2005` added as collaborator
- [ ] Repo URL + summary submitted on the LMS

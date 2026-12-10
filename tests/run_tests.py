#!/usr/bin/env python3
"""
Automated end-to-end checks for the FreshCart Online Grocery Store.

Usage (server must be running on a FRESHLY SEEDED database):
    python3 tests/run_tests.py                       # http://127.0.0.1:8000
    python3 tests/run_tests.py http://localhost:8080

Needs:  pip install requests      (optional helper; the manual TEST_PLAN.md needs nothing)
"""
import json
import random
import re
import string
import sys

import requests

BASE = (sys.argv[1] if len(sys.argv) > 1 else "http://127.0.0.1:8000").rstrip("/")
SUFFIX = "".join(random.choices(string.ascii_lowercase + string.digits, k=5))

passed = failed = 0


def check(name, condition, detail=""):
    global passed, failed
    if condition:
        passed += 1
        print(f"  PASS  {name}")
    else:
        failed += 1
        print(f"  FAIL  {name}  {detail}")


class Client:
    """A browser-like client with its own cookie jar."""

    def __init__(self):
        self.s = requests.Session()

    def get(self, path, **kw):
        kw.setdefault("allow_redirects", True)
        return self.s.get(BASE + path, **kw)

    def token(self, path="/"):
        html = self.get(path).text
        m = re.search(r'name="csrf-token" content="([a-f0-9]+)"', html)
        return m.group(1) if m else ""

    def post(self, path, data=None, csrf=True, follow=True, page="/"):
        data = dict(data or {})
        if csrf:
            data["_csrf"] = self.token(page)
        return self.s.post(BASE + path, data=data, allow_redirects=follow)

    def api(self, method, path, body=None, csrf=True):
        headers = {"Content-Type": "application/json"}
        if csrf:
            headers["X-CSRF-Token"] = self.token()
        return self.s.request(method, BASE + path, data=json.dumps(body) if body is not None else None,
                              headers=headers, allow_redirects=False)

    def login(self, user, pw):
        return self.post("/process-login.php", {"login": user, "password": pw}, page="/login.php")


def stock_of(client, pid):
    for p in client.get("/api/products").json()["data"]["products"]:
        if p["product_id"] == pid:
            return int(p["stock"])
    return None


def order_ids(html):
    return [int(x) for x in re.findall(r"order-show\.php\?id=(\d+)", html)]


# ------------------------------------------------------------------ 1. public pages
print("\n[1] Public pages & search")
anon = Client()
r = anon.get("/")
check("T01 home page loads (200)", r.status_code == 200 and "Fresh groceries" in r.text)
r = anon.get("/products.php")
check("T02 products page lists all 20 seeded products", r.text.count('class="card product-card"') == 20)
check("T03 server-side search q=milk -> 1 product", anon.get("/products.php?q=milk").text.count("product-card\"") == 1)
check("T04 category filter Fruits -> 3 products", anon.get("/products.php?category=Fruits").text.count("product-card\"") == 3)
j = anon.get("/api/products?q=rice").json()
check("T05 JSON API live search returns envelope", j["ok"] is True and len(j["data"]["products"]) == 1)
check("T06 unknown product id -> 404 page, no PHP trace", anon.get("/product-show.php?id=99999").status_code == 404
      and "Stack trace" not in anon.get("/product-show.php?id=abc").text)
check("T07 unknown URL -> 404", anon.get("/does-not-exist.php").status_code == 404)

# ------------------------------------------------------------------ 2. registration & login
print("\n[2] Registration, login, passwords")
cust = Client()
uname = f"shopper_{SUFFIX}"
r = cust.post("/process-registration.php", {"username": uname, "email": f"{uname}@test.com", "password": "Passw0rd!",
                                            "password_confirm": "Passw0rd!", "role": "admin"}, page="/register.php")
check("T08 valid registration logs the user in", f"{uname} (customer)" in r.text,
      "role injection (role=admin in form) must be ignored")
r = Client().post("/process-registration.php", {"username": uname, "email": "other@test.com", "password": "Passw0rd!",
                                                "password_confirm": "Passw0rd!"}, page="/register.php")
check("T09 duplicate username rejected", "already taken" in r.text)
r = Client().post("/process-registration.php", {"username": "ab", "email": "not-an-email", "password": "short",
                                                "password_confirm": "different"}, page="/register.php")
check("T10 invalid username/email/password rejected (server-side)",
      "Username must be" in r.text and "valid email" in r.text and "at least 8" in r.text)
r = Client().post("/process-registration.php", {"username": f"nodigit{SUFFIX}", "email": f"n{SUFFIX}@t.com",
                                                "password": "onlyletters", "password_confirm": "onlyletters"}, page="/register.php")
check("T11 password without a digit rejected", "must contain a digit" in r.text)
r = Client().login("admin", "wrong-password")
check("T12 wrong password -> generic error", "Invalid username or password" in r.text)
r = Client().login("nobody_here", "x")
check("T13 unknown user gives the SAME generic error (no user enumeration)", "Invalid username or password" in r.text)
r = Client().login("' OR 1=1 --", "x")
check("T14 SQL injection in login fails safely", "Invalid username or password" in r.text and r.status_code == 200)
r = Client().login("alice_m", "Customer@123")
check("T15 seeded customer can log in (username)", "Welcome back, alice_m" in r.text)
r = Client().login("alice@grocery.test", "Customer@123")
check("T16 login also works with email", "Welcome back, alice_m" in r.text)

# ------------------------------------------------------------------ 3. CSRF / verbs / access control
print("\n[3] CSRF, HTTP verbs, access control")
c = Client()
r = c.post("/process-login.php", {"login": "admin", "password": "Admin@123"}, csrf=False)
check("T17 POST without CSRF token -> 419", r.status_code == 419)
r = c.s.post(BASE + "/process-login.php", data={"login": "admin", "password": "Admin@123", "_csrf": "forged"})
check("T18 POST with forged CSRF token -> 419", r.status_code == 419)
r = anon.get("/product-delete.php?id=1", allow_redirects=False)
check("T19 GET on POST-only delete endpoint -> 303 redirect, nothing deleted",
      r.status_code == 303 and stock_of(anon, 1) is not None)
r = anon.get("/orders.php", allow_redirects=False)
check("T20 anonymous /orders.php -> redirect to login", r.status_code == 303 and r.headers["Location"].endswith("/login.php"))
for path in ("/dashboard.php", "/users.php", "/product-form.php"):
    r = cust.get(path)
    check(f"T21 customer blocked from {path} (403)", r.status_code == 403)
r = anon.get("/dashboard.php", allow_redirects=False)
check("T22 anonymous blocked from /dashboard.php", r.status_code == 303)

# ------------------------------------------------------------------ 4. cart & checkout & stock
print("\n[4] Cart, checkout, stock handling")
rice_before = stock_of(cust, 11)
cust.post("/cart-add.php", {"product_id": 11, "quantity": 2}, page="/products.php")
r = cust.get("/cart.php")
check("T23 add to cart (form) shows line + total 17,000 RWF", "Rice (5 kg bag)" in r.text and "17,000 RWF" in r.text)
r = cust.api("POST", "/api/cart/add", {"product_id": 8, "quantity": 1})
check("T24 async add-to-cart API returns cart_count=3", r.status_code == 201 and r.json()["data"]["cart_count"] == 3)
r = cust.api("POST", "/api/cart/add", {"product_id": 15, "quantity": 1})
check("T25 out-of-stock product cannot be added (422)", r.status_code == 422 and "out of stock" in r.json()["error"])
r = cust.api("POST", "/api/cart/add", {"product_id": 11, "quantity": 500})
check("T26 quantity above stock/limit rejected (422)", r.status_code == 422)
r = cust.api("POST", "/api/cart/add", {"product_id": 8, "quantity": 1}, csrf=False)
check("T27 cart API without CSRF header -> 419", r.status_code == 419)
r = cust.post("/checkout-place.php", {"delivery_address": "short"}, page="/checkout.php")
check("T28 checkout with too-short address rejected", "Delivery address must be" in r.text)
r = cust.post("/checkout-place.php", {"delivery_address": "KG 7 Ave, Remera, Kigali"}, page="/checkout.php")
check("T29 valid checkout creates order, shows order page", "placed. Thank you" in r.text and "Pending" in r.text)
my_order = order_ids(cust.get("/orders.php").text)[0]
check("T30 stock reduced by checkout (rice -2)", stock_of(cust, 11) == rice_before - 2)
check("T31 cart emptied after checkout", "Your cart is empty" in cust.get("/cart.php").text)
check("T32 order total = 2x8500 + 1x1100 = 18,100 RWF", "18,100 RWF" in cust.get(f"/order-show.php?id={my_order}").text)
r = Client().login("eric_k", "Customer@123")  # separate customer
eric = Client(); eric.login("eric_k", "Customer@123")
check("T33 customer cannot open ANOTHER customer's order (404)", eric.get(f"/order-show.php?id={my_order}").status_code == 404)
check("T34 customer 'My orders' only lists own orders", my_order not in order_ids(eric.get("/orders.php").text))
cust.post("/order-cancel.php", {"id": my_order}, page=f"/order-show.php?id={my_order}")
check("T35 customer cancels Pending order -> status Cancelled", "Cancelled" in cust.get(f"/order-show.php?id={my_order}").text)
check("T36 cancelling restores stock", stock_of(cust, 11) == rice_before)
r = cust.post("/order-cancel.php", {"id": my_order}, page=f"/order-show.php?id={my_order}")
check("T37 cancelled order cannot be cancelled again", "Only Pending orders can be cancelled" in r.text)

# ------------------------------------------------------------------ 5. admin: products CRUD
print("\n[5] Admin: products CRUD + validation")
adm = Client()
r = adm.login("admin", "Admin@123")
check("T38 admin login", "admin (admin)" in r.text)
pname = f"Test Mango {SUFFIX}"
r = adm.post("/product-save.php", {"name": pname, "category": "Fruits", "price": "-5", "stock": "abc", "unit": "bag"},
             page="/product-form.php")
check("T39 invalid product (negative price, bad stock, bad unit) rejected",
      "Price must be" in r.text and "Stock must be" in r.text and "valid unit" in r.text)
adm.post("/product-save.php", {"name": pname, "category": "Fruits", "price": "700", "stock": "15", "unit": "kg"},
         page="/product-form.php")
r = adm.get(f"/products.php?q={pname.replace(' ', '+')}")
check("T40 create product (valid) -> appears in list", pname in r.text)
new_pid = int(re.search(r"product-show\.php\?id=(\d+)", r.text).group(1))
adm.post("/product-save.php", {"id": new_pid, "name": pname + " X", "category": "Fruits", "price": "750", "stock": "9", "unit": "kg"},
         page="/product-form.php")
r = adm.get(f"/product-show.php?id={new_pid}")
check("T41 edit product -> new name/price/stock saved", pname + " X" in r.text and "750 RWF" in r.text and "9 kg available" in r.text)
xss = "<script>alert(1)</script>"
adm.post("/product-save.php", {"name": xss, "category": "Fruits", "price": "1", "stock": "1", "unit": "kg"}, page="/product-form.php")
html = adm.get("/products.php?q=alert").text
check("T42 XSS payload is escaped in HTML output", xss not in html and "&lt;script&gt;alert(1)&lt;/script&gt;" in html)
xss_pid = int(re.search(r"product-show\.php\?id=(\d+)", html).group(1))
r = adm.post("/product-delete.php", {"id": new_pid}, page="/products.php")
check("T43 delete product (no orders) works", "Product deleted" in r.text and adm.get(f"/product-show.php?id={new_pid}").status_code == 404)
adm.post("/product-delete.php", {"id": xss_pid}, page="/products.php")
r = adm.post("/product-delete.php", {"id": 11}, page="/products.php")
check("T44 delete product used in orders -> friendly FK error, row kept", "cannot be deleted" in r.text and stock_of(adm, 11) is not None)

# ------------------------------------------------------------------ 6. admin: orders & order_items CRUD
print("\n[6] Admin: orders & order lines")
bob = Client(); bob.login("alice_m", "Customer@123")
bob.post("/cart-add.php", {"product_id": 1, "quantity": 2}, page="/products.php")
bob.post("/cart-add.php", {"product_id": 6, "quantity": 4}, page="/products.php")
bob.post("/checkout-place.php", {"delivery_address": "KN 5 Rd, Nyarugenge, Kigali"}, page="/checkout.php")
oid = order_ids(bob.get("/orders.php").text)[0]
ban_before, avo_before = stock_of(adm, 1), stock_of(adm, 6)
html = adm.get(f"/order-show.php?id={oid}").text
check("T45 admin sees order with item edit controls (Pending)", "order-item-update.php" in html and "2,800 RWF" in html)
item_id = int(re.search(r'name="item_id" value="(\d+)"', html).group(1))
adm.post("/order-item-update.php", {"order_id": oid, "item_id": item_id, "quantity": 5}, page=f"/order-show.php?id={oid}")
check("T46 update line quantity -> stock adjusted (-3) and total recalculated (5,200 RWF)",
      stock_of(adm, 1) == ban_before - 3 and "5,200 RWF" in adm.get(f"/order-show.php?id={oid}").text)
adm.post("/order-item-add.php", {"order_id": oid, "product_id": 3, "quantity": 2}, page=f"/order-show.php?id={oid}")
check("T47 add order line (Irish Potatoes x2 = 1,200) -> total 6,400 RWF",
      "6,400 RWF" in adm.get(f"/order-show.php?id={oid}").text)
html = adm.get(f"/order-show.php?id={oid}").text
ids = re.findall(r'order-item-remove\.php.*?name="item_id" value="(\d+)"', html, re.S)
for iid in ids[:-1]:
    adm.post("/order-item-remove.php", {"order_id": oid, "item_id": iid}, page=f"/order-show.php?id={oid}")
r = adm.post("/order-item-remove.php", {"order_id": oid, "item_id": ids[-1]}, page=f"/order-show.php?id={oid}")
check("T48 removing the LAST line is refused", "needs at least one line" in r.text)
r = adm.post("/order-status.php", {"id": oid, "status": "Delivered"}, page=f"/order-show.php?id={oid}")
check("T49 illegal transition Pending -> Delivered rejected", "cannot go from Pending to Delivered" in r.text)
r = adm.post("/order-status.php", {"id": oid, "status": "Processing"}, page=f"/order-show.php?id={oid}")
check("T50 legal transition Pending -> Processing works", "now Processing" in r.text)
r = adm.post("/order-item-update.php", {"order_id": oid, "item_id": ids[-1], "quantity": 1}, page=f"/order-show.php?id={oid}")
check("T51 lines of a non-Pending order cannot be edited", "Only Pending orders can be changed" in r.text)
adm.post("/order-status.php", {"id": oid, "status": "Delivered"}, page=f"/order-show.php?id={oid}")
r = adm.post("/order-status.php", {"id": oid, "status": "Cancelled"}, page=f"/order-show.php?id={oid}")
check("T52 Delivered order is final (cannot be cancelled)", "cannot go from Delivered" in r.text)
# delete a pending order -> stock returns
bob.post("/cart-add.php", {"product_id": 4, "quantity": 3}, page="/products.php")
carrot_before = stock_of(adm, 4)
bob.post("/checkout-place.php", {"delivery_address": "KN 5 Rd, Nyarugenge, Kigali"}, page="/checkout.php")
oid2 = order_ids(bob.get("/orders.php").text)[0]
check("T53 checkout reduced carrot stock by 3", stock_of(adm, 4) == carrot_before - 3)
r = adm.post("/order-delete.php", {"id": oid2}, page=f"/order-show.php?id={oid2}")
check("T54 admin deletes Pending order -> stock restored", "deleted" in r.text and stock_of(adm, 4) == carrot_before)
check("T55 admin 'All orders' lists orders of several customers",
      "alice_m" in adm.get("/orders.php").text and "eric_k" in adm.get("/orders.php").text)
check("T56 status filter Pending works", "Pending" in adm.get("/orders.php?status=Pending").text)

# ------------------------------------------------------------------ 7. admin: users CRUD
print("\n[7] Admin: users CRUD")
nu = f"clerk_{SUFFIX}"
adm.post("/user-save.php", {"username": nu, "email": f"{nu}@test.com", "role": "customer", "password": "Clerk1234"}, page="/user-form.php")
html = adm.get(f"/users.php?q={nu}").text
check("T57 admin creates a user", nu in html)
uid = int(re.search(r"user-form\.php\?id=(\d+)", html).group(1))
adm.post("/user-save.php", {"id": uid, "username": nu, "email": f"{nu}@test.com", "role": "admin", "password": ""}, page="/user-form.php")
row = re.search(r"<tr>(?:(?!</tr>).)*?" + nu + r"(?:(?!</tr>).)*</tr>", adm.get(f"/users.php?q={nu}").text, re.S).group(0)
check("T58 admin edits user role (password left blank)", ">admin<" in row)
check("T59 edited user can still log in with old password", "Welcome back" in Client().login(nu, "Clerk1234").text)
r = adm.post("/user-save.php", {"id": 1, "username": "admin", "email": "admin@grocery.test", "role": "customer", "password": ""}, page="/user-form.php")
check("T60 admin cannot demote own account", "cannot remove your own admin role" in r.text)
r = adm.post("/user-delete.php", {"id": 1}, page="/users.php")
check("T61 admin cannot delete own account", "cannot delete your own account" in r.text)
r = adm.post("/user-delete.php", {"id": 2}, page="/users.php")
check("T62 user with orders cannot be deleted (FK)", "has orders" in r.text)
r = adm.post("/user-delete.php", {"id": uid}, page="/users.php")
check("T63 admin deletes a user without orders", "User deleted" in r.text)

# ------------------------------------------------------------------ 8. API + security headers
print("\n[8] JSON API & security")
check("T64 /api/dashboard anonymous -> 401", Client().api("GET", "/api/dashboard", csrf=False).status_code == 401)
check("T65 /api/dashboard as customer -> 403", cust.api("GET", "/api/dashboard", csrf=False).status_code == 403)
d = adm.api("GET", "/api/dashboard", csrf=False).json()
check("T66 /api/dashboard as admin -> JSON stats", d["ok"] and d["data"]["products"] >= 20 and d["data"]["users"] >= 3)
check("T67 /api/products/delete without CSRF -> 419", adm.api("POST", "/api/products/delete", {"id": 999}, csrf=False).status_code == 419)
check("T68 /api/products/delete as customer -> 403", cust.api("POST", "/api/products/delete", {"id": 999}).status_code == 403)
check("T69 /api/products/delete via GET -> 405", adm.api("GET", "/api/products/delete", csrf=False).status_code == 405)
check("T70 /api/products/delete invalid id -> 422", adm.api("POST", "/api/products/delete", {"id": 0}).status_code == 422)
adm.post("/product-save.php", {"name": f"Async Del {SUFFIX}", "category": "Pantry", "price": "10", "stock": "1", "unit": "pack"}, page="/product-form.php")
apid = int(re.search(r"product-show\.php\?id=(\d+)", adm.get(f"/products.php?q=Async+Del+{SUFFIX}").text).group(1))
r = adm.api("POST", "/api/products/delete", {"id": apid})
check("T71 async admin delete via API works", r.status_code == 200 and stock_of(adm, apid) is None)
r = adm.api("POST", "/api/products/delete", {"id": 11})
check("T72 async delete of ordered product -> 409 with message", r.status_code == 409 and "part of existing orders" in r.json()["error"])
check("T73 SQL injection in search returns safely", anon.get("/api/products?q=%27%20OR%20%271%27%3D%271").json()["data"]["products"] == [])
r = anon.get("/")
check("T74 security headers set", r.headers.get("X-Content-Type-Options") == "nosniff"
      and "frame" in r.headers.get("X-Frame-Options", "").lower() or r.headers.get("X-Frame-Options") == "SAMEORIGIN")
check("T75 Content-Security-Policy set", "default-src 'self'" in r.headers.get("Content-Security-Policy", ""))
cookie = requests.get(BASE + "/").headers.get("Set-Cookie", "")
check("T76 session cookie is HttpOnly + SameSite", "HttpOnly" in cookie and "SameSite=Lax" in cookie, cookie)
check("T77 page source contains no raw PHP", "<?php" not in r.text and "<?=" not in r.text)
r = adm.post("/logout.php", {}, page="/")
check("T78 logout works (POST + CSRF)", "logged out" in r.text and "Log in" in r.text)
check("T79 after logout admin pages are closed", adm.get("/dashboard.php", allow_redirects=False).status_code == 303)

print(f"\n==== {passed} passed, {failed} failed ====")
sys.exit(1 if failed else 0)

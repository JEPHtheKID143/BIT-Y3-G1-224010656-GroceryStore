# JSON API

All responses use one envelope: success `{ "ok": true, "data": { … } }`, failure `{ "ok": false, "error": "message" }`.
Every write needs the session cookie **and** the header `X-CSRF-Token` (the token is in `<meta name="csrf-token">`).

| Method | Path | Auth | Body / query | Success | Errors |
|---|---|---|---|---|---|
| GET | `/api/products?q=&category=` | public | optional filters | 200 `{ok,data:{products:[…]}}` | 500 |
| POST | `/api/cart/add` | public + CSRF | `{"product_id":8,"quantity":1}` | 201 `{ok,data:{cart_count}}` | 419 bad CSRF · 422 out of stock / over limit · 405 not POST |
| POST | `/api/products/delete` | **admin** + CSRF | `{"id":12}` | 200 `{ok,data:{id}}` | 401 not logged in · 403 not admin · 419 · 422 bad id · 409 product is in orders · 405 |
| GET | `/api/dashboard` | **admin** | — | 200 `{ok,data:{products,out_of_stock,low_stock,orders,pending,revenue,users}}` | 401 · 403 |

Unknown `/api/*` paths return `404 {"ok":false,"error":"Not found"}`; unexpected server errors return
`500 {"ok":false,"error":"Server error"}` (details only in `logs/app.log`).

Example:

```bash
curl "http://localhost:8000/api/products?q=rice"
# {"ok":true,"data":{"products":[{"product_id":11,"name":"Rice (5 kg bag)","category":"Grains","price":"8500.00","stock":40,"unit":"pack"}]}}
```

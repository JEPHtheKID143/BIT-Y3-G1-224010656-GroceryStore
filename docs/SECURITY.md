# Security checklist

| Threat | Defence | Where |
|---|---|---|
| Plain-text passwords | `password_hash()` on write, `password_verify()` on login, transparent rehash | `Models/User`, `AuthController` |
| SQL injection | PDO **prepared statements** everywhere, `ATTR_EMULATE_PREPARES=false`; only constant strings are concatenated; ENUM-like inputs checked against allow-lists | `src/Models` |
| XSS | `View::e()` (`htmlspecialchars ENT_QUOTES`) on all output; JS builds HTML with `escapeHtml`; CSP `script-src 'self'; style-src 'self'` (no inline JS/CSS) | `Support/View`, `Support/Security`, `assets/js` |
| CSRF | Random per-session token, `hash_equals`; hidden `_csrf` field in every form, `X-CSRF-Token` header for fetch; missing/invalid → 419 | `Support/Csrf` |
| Unsafe GET side-effects | Every mutation is **POST-only**; GET on those URLs redirects (303) | controllers |
| Duplicate submits | Post/Redirect/Get | controllers |
| Broken access control | `Auth::requireLogin/requireAdmin` on each admin action; orders loaded only if owner or admin (otherwise 404); public registration can only create `customer` | `Support/Auth`, `OrderController` |
| Session fixation / theft | `session_regenerate_id(true)` on login/logout, cookie `HttpOnly` + `SameSite=Lax` (+ `Secure` on HTTPS) | `Support/Session`, `Support/Auth` |
| User enumeration | Same message for unknown user and wrong password | `AuthController::login` |
| Input trust | All input re-validated on the server (length, format, ranges, allow-lists); browser validation is only convenience | `Services/Validator` |
| Overselling / race conditions | Atomic stock update + one DB transaction per order operation | `Services/OrderService` |
| Information leakage | `display_errors=0`; exceptions logged to `logs/app.log`; visitors see a generic message; `logs/` is outside `public/` | `Support/ErrorHandler` |
| Clickjacking / sniffing | `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, CSP `frame-ancestors` | `Support/Security` |

Not included (out of scope for the course): login rate-limiting, e-mail verification/password reset, HTTPS termination.

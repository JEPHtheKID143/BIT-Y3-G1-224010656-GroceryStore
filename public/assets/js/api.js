/* Small fetch wrapper used by every async feature.
   Every request carries the CSRF token (from the <meta> tag) and expects the
   JSON envelope  { ok: true, data } | { ok: false, error | errors }.           */
window.Grocery = window.Grocery || {};

window.Grocery.csrf = () =>
  document.querySelector('meta[name="csrf-token"]')?.content || '';

// Base folder when the site is not at the web root (e.g. /BIT-Y3-G1-224010656-GroceryStore)
window.Grocery.base = document.querySelector('meta[name="base-url"]')?.content || '';
window.Grocery.url = (path) => window.Grocery.base + path;

window.Grocery.api = async (path, options = {}) => {
  const res = await fetch(window.Grocery.url(path), {
    credentials: 'same-origin',
    ...options,
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-CSRF-Token': window.Grocery.csrf(),
      ...(options.headers || {}),
    },
  });
  const payload = await res.json().catch(() => ({ ok: false, error: 'Invalid server response' }));
  if (!res.ok || payload.ok === false) {
    const msg = payload.error || Object.values(payload.errors || {}).join(' ') || 'Request failed';
    throw new Error(msg);
  }
  return payload.data;
};

window.Grocery.escapeHtml = (value) =>
  String(value).replace(/[&<>"']/g, (c) =>
    ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

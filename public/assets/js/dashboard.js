/* Refresh dashboard numbers from the JSON API (the server-rendered values are the fallback). */
(async () => {
  const els = document.querySelectorAll('[data-stat]');
  if (!els.length) return;
  try {
    const stats = await window.Grocery.api('/api/dashboard');
    els.forEach((el) => {
      const v = stats[el.dataset.stat];
      if (v !== undefined) el.textContent = el.dataset.stat === 'revenue' ? Number(v).toLocaleString('en-US') : v;
    });
  } catch (e) {
    const out = document.querySelector('#async-status');
    if (out) out.textContent = e.message;
  }
})();

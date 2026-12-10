/* Site-wide behaviour (no inline JavaScript is allowed by our CSP). */

// <form data-confirm="Are you sure?"> asks before submitting (delete buttons etc.)
document.addEventListener('submit', (event) => {
  const form = event.target.closest('form[data-confirm]');
  if (form && !window.confirm(form.dataset.confirm)) event.preventDefault();
});

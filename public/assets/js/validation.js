/* Client-side validation: instant feedback only.
   The server validates everything again and is the real gate.               */
document.querySelectorAll('form[data-validate]').forEach((form) => {
  form.noValidate = true;   // we run the checks ourselves so we can show our own message
  const message = form.querySelector('.form-message');
  const pw = form.querySelector('input[name="password"]');
  const confirm = form.querySelector('input[name="password_confirm"]');

  const show = (text, isError) => {
    if (!message) return;
    message.textContent = text;
    message.classList.toggle('error', isError);
  };

  const checkMatch = () => {
    if (!pw || !confirm) return;
    confirm.setCustomValidity(confirm.value && pw.value !== confirm.value ? 'Passwords do not match.' : '');
  };
  pw?.addEventListener('input', checkMatch);
  confirm?.addEventListener('input', checkMatch);

  // password must contain a letter and a digit (only on create / register)
  const checkStrength = () => {
    if (!pw || !pw.value) return;
    const ok = /[A-Za-z]/.test(pw.value) && /\d/.test(pw.value);
    pw.setCustomValidity(ok ? '' : 'Password must contain a letter and a digit.');
  };
  if (confirm || pw?.minLength > 0) pw?.addEventListener('input', checkStrength);

  form.addEventListener('submit', (event) => {
    checkMatch();
    if (!form.checkValidity()) {
      event.preventDefault();
      form.reportValidity();
      show('Please fix the highlighted fields.', true);
    } else {
      show('', false);
    }
  });
});

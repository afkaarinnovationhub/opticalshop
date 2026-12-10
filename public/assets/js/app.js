/**
 * Small global behaviours (no framework needed):
 *  - data-confirm="Message"  on a <form> or <button>: asks before submitting.
 *  - data-enter-next on a <form>: Enter moves to the next field instead of
 *    submitting (fast keyboard entry); Enter on the last field submits.
 *  - Auto-hide flash messages.
 */
document.addEventListener('submit', function (e) {
  const form = e.target;
  const submitter = e.submitter;
  const msg = (submitter && submitter.dataset.confirm) || form.dataset.confirm;
  if (msg && !window.confirm(msg)) {
    e.preventDefault();
  }
}, true);

document.addEventListener('keydown', function (e) {
  if (e.key !== 'Enter' || e.shiftKey || e.ctrlKey || e.altKey || e.metaKey) return;
  const el = e.target;
  const form = el.form;
  if (!form || !form.hasAttribute('data-enter-next')) return;
  if (el.tagName === 'TEXTAREA' || el.tagName === 'BUTTON' || el.type === 'submit' || el.type === 'checkbox' || el.type === 'radio') return;

  const fields = Array.from(form.querySelectorAll('input, select, textarea'))
    .filter(f => f.type !== 'hidden' && !f.disabled && !f.readOnly && f.offsetParent !== null && f.tabIndex >= 0);
  const i = fields.indexOf(el);
  if (i > -1 && i < fields.length - 1) {
    e.preventDefault();
    fields[i + 1].focus();
    if (fields[i + 1].select) fields[i + 1].select();
  }
  // last field: let the browser submit normally
});

document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[data-flash]').forEach(function (el) {
    setTimeout(function () {
      el.style.transition = 'opacity .4s';
      el.style.opacity = '0';
      setTimeout(function () { el.remove(); }, 400);
    }, 6000);
  });
});

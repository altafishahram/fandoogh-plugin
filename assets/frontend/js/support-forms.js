(function () {
  'use strict';
  document.addEventListener('submit', async function (event) {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.classList.contains('fa-support-form')) return;
    event.preventDefault();
    if (form.dataset.sending === '1' || !form.reportValidity()) return;
    const button = form.querySelector('button[type="submit"]');
    const status = form.querySelector('.fa-form-status');
    form.dataset.sending = '1';
    button.disabled = true;
    form.setAttribute('aria-busy', 'true');
    status.textContent = 'در حال ارسال…';
    try {
      const response = await fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin' });
      const result = await response.json();
      status.textContent = typeof result.data?.message === 'string' ? result.data.message : 'پاسخ سرور معتبر نیست.';
      if (response.ok && result.success) form.reset();
    } catch (error) {
      status.textContent = 'ارتباط با سرور برقرار نشد؛ دوباره تلاش کنید.';
    } finally {
      delete form.dataset.sending;
      button.disabled = false;
      form.removeAttribute('aria-busy');
    }
  });
})();

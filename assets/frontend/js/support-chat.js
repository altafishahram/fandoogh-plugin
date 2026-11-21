(() => {
  'use strict';
  document.querySelectorAll('.fa-support-chat').forEach(root => {
    const log = root.querySelector('.fa-support-messages');
    const form = root.querySelector('form');
    const status = root.querySelector('.fa-support-status');
    const button = form.querySelector('button');
    let cursor = 0;
    let pending = false;
    const request = async (action, data = {}) => {
      const response = await fetch(root.dataset.url, {method: 'POST', credentials: 'same-origin', body: new URLSearchParams({action, nonce: root.dataset.nonce, ...data})});
      const result = await response.json();
      if (!response.ok || !result.success) throw new Error(result.data?.message || 'ارتباط ناموفق بود. دوباره تلاش کنید.');
      return result.data;
    };
    const poll = async () => {
      if (pending || document.hidden) return;
      pending = true;
      try {
        const data = await request('fa_support_poll', {cursor});
        for (const message of data.messages) {
          const item = document.createElement('p');
          item.className = message.sender === 'admin' ? 'fa-support-admin' : 'fa-support-user';
          item.textContent = message.message;
          log.append(item);
        }
        cursor = data.cursor;
        if (data.messages.length) log.scrollTop = log.scrollHeight;
      } catch (error) { status.textContent = error.message; }
      finally { pending = false; }
    };
    form.addEventListener('submit', async event => {
      event.preventDefault();
      if (button.disabled) return;
      button.disabled = true;
      try {
        await request('fa_support_send', {message: form.elements.message.value});
        // Only polling advances the receive cursor: replies arriving during send remain visible.
        form.reset();
        status.textContent = 'پیام ذخیره شد.';
        await poll();
      } catch (error) { status.textContent = error.message; }
      finally { button.disabled = false; }
    });
    poll();
    const timer = setInterval(() => { if (!root.isConnected) clearInterval(timer); else poll(); }, 10000);
  });
})();

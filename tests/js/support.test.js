import { afterEach, describe, expect, it, vi } from 'vitest';
import { readFileSync } from 'node:fs';

const chatSource = readFileSync('assets/frontend/js/support-chat.js', 'utf8');
const formSource = readFileSync('assets/frontend/js/support-forms.js', 'utf8');
const flush = async () => { for (let i = 0; i < 10; i++) await Promise.resolve(); };
const response = data => ({ ok: true, json: async () => ({ success: true, data }) });

afterEach(() => { vi.useRealTimers(); vi.unstubAllGlobals(); document.body.innerHTML = ''; });

describe('support chat security and conversation delivery', () => {
  it('renders untrusted bot content as literal text', async () => {
    vi.useFakeTimers();
    Object.defineProperty(document, 'hidden', { configurable: true, value: false });
    document.body.innerHTML = '<section class="fa-support-chat" data-url="/ajax" data-nonce="test"><div class="fa-support-messages"></div><form><textarea name="message"></textarea><button>Send</button></form><p class="fa-support-status"></p></section>';
    const payload = '<img src=x onerror="window.compromised=true">';
    vi.stubGlobal('fetch', vi.fn(async () => response({ messages: [{ id: 1, sender: 'admin', message: payload }], cursor: 1 })));
    window.eval(chatSource);
    await flush();
    expect(document.querySelector('.fa-support-messages').textContent).toBe(payload);
    expect(document.querySelector('.fa-support-messages img')).toBeNull();
    expect(window.compromised).toBeUndefined();
  });

  it('does not skip a reply arriving before send confirmation', async () => {
    vi.useFakeTimers();
    Object.defineProperty(document, 'hidden', { configurable: true, value: false });
    document.body.innerHTML = '<section class="fa-support-chat" data-url="/ajax" data-nonce="test"><div class="fa-support-messages"></div><form><textarea name="message"></textarea><button>Send</button></form><p class="fa-support-status"></p></section>';
    let polls = 0;
    const cursors = [];
    vi.stubGlobal('fetch', vi.fn(async (_, options) => {
      if (options.body.get('action') === 'fa_support_send') return response({ id: 12 });
      cursors.push(options.body.get('cursor'));
      polls++;
      return response(polls === 1 ? { messages: [], cursor: 0 } : { messages: [{ id: 11, sender: 'admin', message: 'reply before send' }, { id: 12, sender: 'user', message: 'new message' }], cursor: 12 });
    }));
    window.eval(chatSource); await flush();
    const form = document.querySelector('form');
    form.elements.message.value = 'new message';
    form.dispatchEvent(new Event('submit', { cancelable: true }));
    await flush();
    expect(cursors).toEqual(['0', '0']);
    expect(document.querySelector('.fa-support-messages').textContent).toContain('reply before send');
  });
});

describe('native forms', () => {
  it('keeps entered values after failure and treats errors as text', async () => {
    document.body.innerHTML = '<form class="fa-support-form" action="/ajax"><input name="fields[name]" value="Alice"><button type="submit">Send</button><p class="fa-form-status"></p></form>';
    const form = document.querySelector('form');
    form.reportValidity = () => true;
    const reset = vi.spyOn(form, 'reset');
    vi.stubGlobal('fetch', vi.fn(async () => ({ ok: false, json: async () => ({ success: false, data: { message: '<img src=x onerror=alert(1)>' } }) })));
    window.eval(formSource);
    form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
    await flush();
    expect(reset).not.toHaveBeenCalled();
    expect(form.querySelector('input').value).toBe('Alice');
    expect(form.querySelector('.fa-form-status img')).toBeNull();
    expect(form.querySelector('button').disabled).toBe(false);
  });
});

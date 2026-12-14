// A guest's checkout hands the order to core's oscGuestCheckout and places what comes back; a signed-in buyer never touches it. Use: node tests/campus-checkout-guest.test.mjs
import { readFileSync } from 'node:fs';
import vm from 'node:vm';
import assert from 'node:assert/strict';

const code = readFileSync(new URL('../js/campus-checkout.js', import.meta.url), 'utf8');
const flush = async () => { for (let i = 0; i < 6; i++) await new Promise((r) => setImmediate(r)); };

/** The checkout script on a stub page. `core` is the stubbed window.oscGuestCheckout; null for a signed-in buyer. */
async function page({ guest, needsAccount = false, core }) {
  const listeners = {};
  function node() {
    const kids = {};
    return {
      hidden: false, textContent: '', disabled: false, title: '', value: '', attrs: {}, children: [],
      classList: { toggle() {}, add() {}, remove() {}, contains: () => false },
      querySelector(s) { return kids[s] || (kids[s] = node()); },
      querySelectorAll: () => [],
      appendChild(c) { this.children.push(c); return c; },
      setAttribute(k, v) { this.attrs[k] = String(v); },
      getAttribute(k) { return k in this.attrs ? this.attrs[k] : null; },
      hasAttribute(k) { return k in this.attrs; },
      removeAttribute(k) { delete this.attrs[k]; },
      addEventListener(type, fn) { (listeners[type] ||= []).push(fn); }, focus() {}, scrollIntoView() {},
      closest: () => null,
    };
  }
  const form = node();
  if (guest) form.attrs['data-guest'] = '';
  form.elements = [];
  form.querySelector('[data-address-picker] input[type=radio]:checked').value = '';
  const meta = { getAttribute: () => JSON.stringify({ url: 'http://x/api/v1', token: 't', header: 'X-Page-Token' }) };
  const calls = [];
  const went = [];
  const quote = {
    lines: [{ variant: 5, qty: 1, listing: { id: 9, title: 'Mug' }, amount: '10.00', available: true }],
    needs_shipping: false, needs_payment: true, shipping_methods: [], problems: [], gateways: [{ id: 'cod', name: 'Cash on delivery' }, { id: 'offline', name: 'Bank transfer' }],
    totals: { subtotal: '10.00', total: '10.00' }, needs_account: needsAccount ? { message: 'Sign in to buy courses.' } : null,
  };
  const fetch = (url, init) => {
    calls.push({ url: String(url), init });
    if (String(url).includes('/cart/quote')) return Promise.resolve({ ok: true, status: 200, json: () => Promise.resolve({ data: quote }) });
    return new Promise(() => {});
  };
  let cleared = 0;
  const win = { campusCart: { lines: () => [{ v: 5, q: 1 }], quote: () => Promise.resolve(), coupon: () => '', clear() { cleared++; } } };
  if (core) win.oscGuestCheckout = core;
  win.window = win;
  vm.runInNewContext(code, {
    window: win,
    document: {
      querySelector: (s) => (s === '[data-checkout]' ? form : s === 'meta[name="shopclass-api"]' ? meta : null),
      getElementById: () => null, createElement: node, addEventListener() {},
    },
    location: { href: 'http://x/checkout', assign: (u) => went.push(String(u)) },
    sessionStorage: { getItem: () => null, setItem() {}, removeItem() {} },
    URL, URLSearchParams, fetch, FormData, AbortController, setTimeout: () => 0, clearTimeout() {},
  });
  await flush();
  const submit = async () => { (listeners.submit || []).forEach((fn) => fn({ preventDefault() {} })); await flush(); };
  return { form, calls, went, submit, cleared: () => cleared, alert: form.querySelector('[data-alert]'), top: form.querySelector('[data-top-err]'), place: form.querySelector('[data-place]') };
}

/** A stand-in for core's object: records what it was given and answers with `reply`. */
function stubCore(reply) {
  const seen = { quotes: [], places: [] };
  return {
    seen,
    quote: (form, q) => { seen.quotes.push(q); return { blocked: !!(q && q.needs_account) }; },
    place: (form, payload) => { seen.places.push(payload); return Promise.resolve(typeof reply === 'function' ? reply() : reply); },
  };
}

// A guest's Place order goes to core's object, and nothing goes to account/orders.
let core = stubCore({ go: 'http://x/orders/7?placed=1' });
let p = await page({ guest: true, core });
assert.equal(core.seen.quotes.length > 0, true, 'every quote is handed to core');
assert.equal(core.seen.quotes.at(-1).lines.length, 1, 'the quote itself');
await p.submit();
assert.equal(core.seen.places.length, 1, 'Place order calls core\'s place()');
assert.equal(core.seen.places[0].gateway, 'cod', 'with the picked payment method');
assert.equal(core.seen.places[0].lines[0].variant, 5, 'and the cart lines');
assert.equal(p.calls.some((c) => c.url.includes('account/orders')), false, 'a guest never posts to account/orders');
assert.deepEqual(p.went, ['http://x/orders/7?placed=1'], 'the page core answers with is opened');
assert.equal(p.cleared(), 1, 'and the cart is emptied');

// A refusal core already showed beside the field adds nothing; one it did not show goes in the alert.
core = stubCore({ errors: [{ pointer: '/email', code: 'invalid', message: 'Enter a valid e-mail address.', shown: true }] });
p = await page({ guest: true, core });
await p.submit();
assert.equal(p.alert.hidden, true, 'a shown e-mail error is not repeated');
assert.equal(p.went.length, 0);
assert.equal(p.place.disabled, false, 'Place order works again');

core = stubCore({ errors: [{ pointer: '/captcha', code: 'required', message: 'Complete the security check, then place your order.' }] });
p = await page({ guest: true, core });
await p.submit();
assert.equal(p.alert.textContent, 'Complete the security check, then place your order.', 'the security check word is core\'s');

core = stubCore({ errors: [{ pointer: '/gateway', code: 'too_many_open', message: 'Not available: this e-mail has an unpaid bank transfer order.' }] });
p = await page({ guest: true, core });
await p.submit();
assert.equal(p.top.textContent, 'Not available: this e-mail has an unpaid bank transfer order.', 'the bank transfer line is shown above the form');
assert.equal(p.top.hidden, false);

core = stubCore({ errors: [{ pointer: '', code: 'failed', message: 'Too many tries. Wait a minute and try again.', status: 429 }], status: 429 });
p = await page({ guest: true, core });
await p.submit();
assert.equal(p.alert.textContent, 'Too many tries. Wait a minute and try again.', 'a refusal that is not a 422 shows core\'s words');

// A cart core says needs an account: Place order is hidden and nothing is placed.
core = stubCore({ go: 'http://x/orders/7' });
p = await page({ guest: true, needsAccount: true, core });
assert.equal(p.place.hidden, true, 'the account notice replaces Place order');
await p.submit();
assert.equal(core.seen.places.length, 0, 'nothing is placed');
assert.equal(p.calls.some((c) => c.url.includes('/orders')), false);

core = stubCore({ go: 'http://x/orders/7' });
p = await page({ guest: true, core });
assert.equal(p.place.hidden, false, 'a cart that needs no account keeps Place order');

// A signed-in buyer: the API, never core's guest object.
core = stubCore({ go: 'http://x/orders/7' });
p = await page({ guest: false, core });
assert.equal(core.seen.quotes.length, 0, 'a buyer\'s quotes are not handed to the guest object');
await p.submit();
assert.equal(core.seen.places.length, 0);
assert.equal(p.calls.some((c) => c.url.endsWith('/account/orders') && c.init.method === 'POST'), true, 'a buyer posts to account/orders');
console.log('campus-checkout-guest ok');

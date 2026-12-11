// A guest's cart with a course: the account notice stands in for Place order, as for a free order. Use: node tests/campus-checkout-course.test.mjs
import { readFileSync } from 'node:fs';
import vm from 'node:vm';
import assert from 'node:assert/strict';

const code = readFileSync(new URL('../js/campus-checkout.js', import.meta.url), 'utf8');
const plain = (o) => JSON.parse(JSON.stringify(o));

/** The checkout script on a stub page; `answer(url)` gives the listings read's body. */
async function page(answer) {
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
      removeAttribute(k) { delete this.attrs[k]; },
      addEventListener(type, fn) { (listeners[type] ||= []).push(fn); }, focus() {}, scrollIntoView() {},
      closest: () => null,
    };
  }
  const form = node();
  form.attrs['data-guest-url'] = 'http://x/index.php?page=billing&action=guest_checkout';
  const email = { name: 'email', value: 'anna@example.com', focus() {} };
  const inputs = [{ name: 'CSRFName', value: 'n' }, { name: 'CSRFToken', value: 't' }, { name: 'cf-turnstile-response', value: 'solved' }, email];
  form.elements = inputs;
  form.elements.email = email;
  form.querySelector('[data-address-picker] input[type=radio]:checked').value = '';
  const box = form.querySelector('[data-free-account]');
  box.hidden = true;
  box.querySelector('[data-free-title]').textContent = 'Free orders need an account';
  box.querySelector('[data-free-text]').textContent = 'Sign in or create an account to get these items.';
  const meta = { getAttribute: () => JSON.stringify({ url: 'http://x/api/v1', token: 't', header: 'X-Page-Token' }) };
  const calls = [];
  const fetch = (url) => {
    const u = new URL(String(url));
    calls.push(u);
    if (u.pathname.endsWith('/listings')) return Promise.resolve({ ok: true, status: 200, json: () => Promise.resolve(answer(u)) });
    if (u.pathname.endsWith('/cart/quote')) {
      return Promise.resolve({ ok: true, status: 200, json: () => Promise.resolve({ data: {
        lines: [{ variant: 5, qty: 1, listing: { id: 9, title: 'Python basics' }, amount: '10.00', available: true }, { variant: 6, qty: 1, listing: { id: 3, title: 'Book' }, amount: '5.00', available: true }],
        needs_shipping: false, needs_payment: true, shipping_methods: [], problems: [], gateways: [{ id: 'cod', name: 'Cash on delivery' }],
        totals: { subtotal: '15.00', total: '15.00' },
      } }) });
    }
    return new Promise(() => {});
  };
  const win = { campusCart: { lines: () => [{ v: 5, q: 1 }, { v: 6, q: 1 }], quote: () => Promise.resolve(), coupon: () => '', clear() {} } };
  win.window = win;
  vm.runInNewContext(code, {
    window: win,
    document: {
      querySelector: (s) => (s === '[data-checkout]' ? form : s === 'meta[name="shopclass-api"]' ? meta : null),
      getElementById: () => null, createElement: node, addEventListener() {},
    },
    location: { href: 'http://x/checkout', assign() {} },
    sessionStorage: { getItem: () => null, setItem() {}, removeItem() {} },
    URL, URLSearchParams, fetch, FormData, AbortController, setTimeout: () => 0, clearTimeout() {},
  });
  for (let i = 0; i < 6; i++) await new Promise((r) => setImmediate(r));
  const before = calls.length;
  (listeners.submit || []).forEach((fn) => fn({ preventDefault() {} }));
  for (let i = 0; i < 3; i++) await new Promise((r) => setImmediate(r));

  return { win, form, box, calls, posted: calls.slice(before).some((u) => u.href === form.attrs['data-guest-url']) };
}

const course = await page(() => ({ data: [{ id: 9, ext: { lms: { course: { is_course: true } } } }, { id: 3, ext: {} }] }));
const read = course.calls.find((u) => u.pathname.endsWith('/listings'));
assert.ok(read, 'the cart\'s listings are read');
assert.equal(read.searchParams.get('ids'), '3,9', 'once, for every listing id, sorted');
assert.equal(read.searchParams.get('fields'), 'id,ext', 'only the ids and the plugins\' facts');
assert.equal(course.calls.filter((u) => u.pathname.endsWith('/listings')).length, 1, 'a second quote of the same cart asks nothing more');
assert.equal(course.box.hidden, false, 'a course shows the account notice');
assert.equal(course.box.querySelector('[data-free-title]').textContent, 'Courses need an account', 'in the course words');
assert.equal(course.form.querySelector('[data-place]').hidden, true, 'Place order is hidden');
assert.equal(course.form.querySelector('[data-captcha]').hidden, true, 'and so is the security check');
assert.equal(course.posted, false, 'the form posts nothing');

const books = await page(() => ({ data: [{ id: 9, ext: { lms: { course: { is_course: false } } } }, { id: 3, ext: {} }] }));
assert.equal(books.box.hidden, true, 'no course, no notice');
assert.equal(books.form.querySelector('[data-place]').hidden, false, 'Place order stays');
assert.equal(books.box.querySelector('[data-free-title]').textContent, 'Free orders need an account', 'the free-order words stay');

const failed = await page(() => null);
assert.equal(failed.form.querySelector('[data-place]').hidden, false, 'a failed read leaves the checkout open');

// The pure rules.
assert.equal(course.win.campusHasCourse([{ ext: { lms: { is_course: true } } }]), true, 'the older flat shape counts');
assert.equal(course.win.campusHasCourse([{ ext: { lms: { course: null } } }, null, {}]), false, 'nothing else does');
assert.equal(course.win.campusHasCourse('x'), false);
assert.deepEqual(plain(course.win.campusQuoteListingIds({ lines: [{ listing: { id: 4 } }, { listing: { id: 2 } }, { listing: { id: 4 } }, { listing: {} }] })), [2, 4], 'unique, sorted, no blanks');
console.log('campus-checkout-course ok');

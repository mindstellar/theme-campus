// Runs js/campus-preview.js against a small stand-in preview page. Use: node tests/campus-preview.test.mjs
import { readFileSync } from 'node:fs';
import vm from 'node:vm';
import assert from 'node:assert/strict';

const code = readFileSync(new URL('../js/campus-preview.js', import.meta.url), 'utf8');

class Element {
  constructor(tag, attrs = {}) { this.tagName = tag; this.attrs = attrs; this.textContent = ''; this.children = null; }
  getAttribute(name) { return name in this.attrs ? this.attrs[name] : null; }
  setAttribute(name, value) { this.attrs[name] = value; }
  removeAttribute(name) { delete this.attrs[name]; }
  appendChild(node) { (this.children ||= []).push(node); }
  replaceChildren(frag) { this.children = frag.children || []; }
}

// A hero section with a heading and a lead, as the theme prints them in the preview.
function page() {
  const h1 = new Element('H1', { 'data-field': 'title', 'data-default': 'Learn *well.*' });
  const lead = new Element('P', { 'data-field': 'text' });
  const hero = new Element('SECTION', { 'data-sec': '7' });
  hero.querySelectorAll = () => [h1, lead];
  const root = new Element('HTML', { 'data-osc-allow-data-theme': 'light dark system' });
  const sent = [];
  const listeners = {};
  const document = {
    documentElement: root,
    querySelector: () => null,
    querySelectorAll: (s) => (s === '[data-sec]' ? [hero] : []),
    createDocumentFragment: () => new Element('#fragment'),
    createElement: (tag) => new Element(tag.toUpperCase()),
    createTextNode: (text) => ({ text }),
    addEventListener() {},
  };
  const window = { addEventListener: (type, fn) => { listeners[type] = fn; }, parent: { postMessage: (m) => sent.push(m) } };
  vm.runInNewContext(code, { document, window, location: { origin: 'http://school.test', href: 'http://school.test/' }, URL, Element });
  const say = (data, origin = 'http://school.test') => listeners.message({ origin, data: { type: 'osc-customiser', ...data } });
  return { h1, lead, root, sent, say };
}
const plain = (o) => JSON.parse(JSON.stringify(o));
const parts = (node) => node.children.map((c) => (c.text !== undefined ? c.text : '<' + c.className + '>' + c.textContent));

const p = page();
assert.deepEqual(plain(p.sent), [{ type: 'osc-customiser', ready: true }], 'it tells the customiser it is ready');

p.say({ text: { section: 7, field: 'text', value: 'Short <b>lessons</b>' } });
assert.equal(p.lead.textContent, 'Short <b>lessons</b>', 'a text field is written as text');

p.say({ text: { section: 7, field: 'title', value: 'Study *at home* today' } });
assert.deepEqual(parts(p.h1), ['Study ', '<hl>at home', ' today'], 'starred words in the heading become the highlight');

p.say({ text: { section: 7, field: 'title', value: '  ' } });
assert.deepEqual(parts(p.h1), ['Learn ', '<hl>well.', ''], 'an emptied field shows the default text');

p.say({ text: { section: 7, field: 'missing', value: 'x' } });
assert.deepEqual(plain(p.sent.at(-1)), { type: 'osc-customiser', missed: true }, 'a field that is not on the page is reported');

p.say({ set: { attr: 'data-theme', value: 'dark' } });
assert.equal(p.root.getAttribute('data-theme'), 'dark', 'a listed scheme is set on <html>');
p.say({ set: { attr: 'data-theme', value: 'pink' } });
p.say({ set: { attr: 'onclick', value: 'dark' } });
assert.deepEqual([p.root.getAttribute('data-theme'), p.root.getAttribute('onclick')], ['dark', null], 'a value or attribute that is not listed is ignored');
p.say({ set: { attr: 'data-theme', value: 'system' } });
assert.equal(p.root.getAttribute('data-theme'), null, 'System removes the attribute');

p.say({ text: { section: 7, field: 'text', value: 'From elsewhere' } }, 'http://evil.test');
assert.equal(p.lead.textContent, 'Short <b>lessons</b>', 'a message from another origin changes nothing');

console.log('PASS  campus-preview text, scheme and origin');

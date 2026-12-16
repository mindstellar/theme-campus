/*
 * Campus course page: variant pickers, Add to cart, Buy now and the phone buy bar.
 */
(function () {
  'use strict';

  var box = document.querySelector('[data-buybox]');
  if (!box) return;

  var rows = [];
  var text = {};
  try {
    rows = JSON.parse(box.dataset.variants || '[]');
    text = JSON.parse(box.dataset.i18n || '{}');
  } catch (e) { rows = []; }
  if (!Array.isArray(rows)) rows = [];

  var groups = Array.prototype.map.call(box.querySelectorAll('.opt[data-option]'), function (el) {
    return { name: el.dataset.option, label: el.querySelector('[data-option-value]'), buttons: el.querySelectorAll('button[data-value]') };
  });
  var names = groups.map(function (g) { return g.name; });
  var priceEl = box.querySelector('[data-price]');
  var wasEl = box.querySelector('[data-was]');
  var stockEl = box.querySelector('[data-stock]');
  var barPrice = document.querySelector('[data-bar-price]');
  var bar = document.querySelector('[data-buy-bar]');
  var cur = null;

  function toast(msg) {
    if (typeof window.campusToast === 'function') window.campusToast(msg);
  }

  function opt(r, name) { return (r.options || {})[name]; }

  /* The variant that keeps the earlier choices, matches this one, and is in stock if any is. */
  function pick(name, value) {
    var idx = names.indexOf(name);
    var best = null;
    var score = -1;
    rows.forEach(function (r) {
      for (var i = 0; i < idx; i++) if (opt(r, names[i]) !== opt(cur, names[i])) return;
      if (opt(r, name) !== value) return;
      var sc = r.in_stock ? 100 : 0;
      for (var j = idx + 1; j < names.length; j++) if (opt(r, names[j]) === opt(cur, names[j])) sc++;
      if (sc > score) { score = sc; best = r; }
    });
    if (best) apply(best);
  }

  function apply(r) {
    cur = r;
    groups.forEach(function (g, gi) {
      var val = opt(r, g.name) || '';
      if (g.label) g.label.textContent = val;
      g.buttons.forEach(function (b) {
        b.setAttribute('aria-pressed', String(b.dataset.value === val));
        var ok = gi === 0 || rows.some(function (x) {
          if (!x.in_stock || opt(x, g.name) !== b.dataset.value) return false;
          for (var i = 0; i < gi; i++) if (opt(x, names[i]) !== opt(r, names[i])) return false;
          return true;
        });
        b.classList.toggle('sold', !ok);
        if (!b.querySelector('img, span')) {
          if (ok) b.removeAttribute('aria-label');
          else b.setAttribute('aria-label', String(text.sold || '%s').replace('%s', b.dataset.value));
        }
      });
    });
    if (priceEl) priceEl.textContent = r.free ? (text.free || r.price) : r.price;
    if (wasEl) {
      wasEl.textContent = r.was || '';
      wasEl.hidden = !(r.off >= 1);
    }
    if (barPrice) barPrice.textContent = r.free ? (text.free || r.price) : r.price;
    if (stockEl) {
      stockEl.hidden = r.in_stock;
      if (!r.in_stock) stockEl.textContent = text.out || '';
    }
    document.querySelectorAll('[data-add], [data-buy-now]').forEach(function (b) { b.disabled = !r.in_stock; });
  }

  if (rows.length && groups.length) {
    var start = rows[0];
    var picked = {};
    groups.forEach(function (g) {
      g.buttons.forEach(function (b) { if (b.getAttribute('aria-pressed') === 'true') picked[g.name] = b.dataset.value; });
    });
    rows.forEach(function (r) {
      if (names.every(function (n) { return opt(r, n) === picked[n]; })) start = r;
    });
    cur = start;
    box.addEventListener('click', function (e) {
      var b = e.target.closest('.opt button[data-value]');
      if (!b || !cur) return;
      pick(b.closest('.opt').dataset.option, b.dataset.value);
    });
  } else if (rows.length) {
    cur = rows[0];
  }

  function added(btn) {
    var label = btn.querySelector('[data-add-label]');
    if (!label) return;
    if (btn.dataset.was === undefined) btn.dataset.was = label.textContent;
    clearTimeout(+btn.dataset.timer || 0);
    btn.classList.add('done');
    label.textContent = text.added || 'Added';
    btn.dataset.timer = String(setTimeout(function () {
      btn.classList.remove('done');
      label.textContent = btn.dataset.was;
      delete btn.dataset.was;
    }, 1400));
  }

  document.addEventListener('click', function (e) {
    var addBtn = e.target.closest('[data-add]');
    var nowBtn = e.target.closest('[data-buy-now]');
    if (!addBtn && !nowBtn) return;
    if (!cur || !cur.in_stock) return;
    if (!window.campusCart) { toast(text.failed || ''); return; }
    if (!window.campusCart.add(cur.id, 1, { open: !nowBtn, single: box.hasAttribute('data-single-seat') })) return;
    if (nowBtn) {
      var drawer = document.querySelector('[data-cart-drawer]');
      location.href = (drawer && drawer.dataset.checkout) || box.dataset.checkout || '/';
      return;
    }
    added(addBtn);
  });

  /* The phone bar shows once the buy box has scrolled out of view. */
  if (bar && 'IntersectionObserver' in window) {
    new IntersectionObserver(function (entries) {
      var e = entries[entries.length - 1];
      bar.classList.toggle('is-on', !e.isIntersecting && e.boundingClientRect.bottom < 0);
    }).observe(box);
  }
})();

/* One click enrols once. */
document.addEventListener('submit', function (e) {
  var form = e.target.closest ? e.target.closest('.enrol-form') : null;
  if (!form) return;
  form.querySelectorAll('button[type="submit"]').forEach(function (b) { setTimeout(function () { b.disabled = true; }, 0); });
});

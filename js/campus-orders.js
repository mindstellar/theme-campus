/*
 * Campus orders. Buy again fills the cart. Pay now and Cancel are core's order-actions script;
 * its messages come here as osc:toast.
 */
(function () {
  'use strict';

  var T = {
    again_ok: 'Items added to your cart',
    again_no: 'Those items are no longer available'
  };
  try {
    var raw = document.getElementById('campus-orders-i18n');
    if (raw) Object.assign(T, JSON.parse(raw.textContent || '{}'));
  } catch (e) { /* keep defaults */ }

  function say(text) {
    if (typeof window.campusToast === 'function') window.campusToast(text);
  }

  document.addEventListener('osc:toast', function (e) {
    if (e && e.detail && e.detail.message) say(e.detail.message);
  });

  /* Buy again: [{v, q}] with whole numbers only, so nothing else reaches the cart. */
  function buyAgain(btn) {
    var list = [];
    try { list = JSON.parse(btn.getAttribute('data-buy-again') || '[]'); } catch (e) { /* bad value */ }
    var lines = (Array.isArray(list) ? list : []).filter(function (l) {
      return l && Number.isInteger(l.v) && l.v > 0 && Number.isInteger(l.q) && l.q > 0 && l.q <= 20;
    });
    if (!lines.length || !window.campusCart) { say(T.again_no); return; }
    lines.forEach(function (l) { window.campusCart.add(l.v, l.q); });
    say(T.again_ok);
    if (typeof window.campusCart.open === 'function') window.campusCart.open();
  }

  document.addEventListener('click', function (e) {
    var t = e.target;
    if (!t || !t.closest) return;
    var again = t.closest('[data-buy-again]');
    if (again) { e.preventDefault(); buyAgain(again); }
  });
})();

/*
 * Campus core: colour scheme toggle, search suggestions, phone search, Explore and account menus, toast.
 * No dependencies.
 */
(function () {
  'use strict';

  var root = document.documentElement;
  var T = { products: 'Courses', seeAll: 'See all results for “%s”', noMatch: 'No courses match “%s”. Try a shorter word.', scheme: 'Colour scheme', system: 'System', light: 'Light', dark: 'Dark' };

  function loadText() {
    var el = document.getElementById('campus-i18n');
    if (!el) return;
    try { Object.assign(T, JSON.parse(el.textContent || '{}')); } catch (e) { /* keep defaults */ }
  }

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text !== undefined) n.textContent = text;
    return n;
  }

  function safeUrl(u) {
    try {
      var p = new URL(u, location.href);
      return p.protocol === 'http:' || p.protocol === 'https:' ? p.href : '';
    } catch (e) { return ''; }
  }

  /* One small confirmation at the bottom of the screen; a new one replaces the last. */
  window.campusToast = function (text) {
    document.querySelectorAll('.toast').forEach(function (old) { old.remove(); });
    var t = el('div', 'toast', String(text));
    t.setAttribute('role', 'status');
    document.body.appendChild(t);
    requestAnimationFrame(function () { t.classList.add('on'); });
    setTimeout(function () { t.classList.remove('on'); setTimeout(function () { t.remove(); }, 250); }, 2200);
  };

  /* Colour scheme: system -> light -> dark */
  var ORDER = ['system', 'light', 'dark'];
  var ICON = { system: 'i-contrast', light: 'i-sun', dark: 'i-moon' };

  /* With no saved choice, start from the owner default printed on <html data-theme>. */
  function storedScheme() {
    var v = null;
    try { v = localStorage.getItem('campus-scheme'); } catch (e) { /* private mode */ }
    if (ORDER.indexOf(v) > -1) return v;
    var owner = root.getAttribute('data-theme');
    return owner === 'light' || owner === 'dark' ? owner : 'system';
  }

  function initScheme() {
    var buttons = document.querySelectorAll('[data-scheme-toggle]');
    if (!buttons.length) return;
    var current = storedScheme();

    function paint() {
      var label = T.scheme + ': ' + T[current];
      buttons.forEach(function (btn) {
        btn.setAttribute('aria-label', label);
        btn.setAttribute('title', label);
        btn.setAttribute('aria-pressed', current === 'system' ? 'false' : 'true');
        var use = btn.querySelector('use');
        if (use) use.setAttribute('href', '#' + ICON[current]);
        else btn.textContent = label;
      });
    }

    buttons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        current = ORDER[(ORDER.indexOf(current) + 1) % ORDER.length];
        if (current === 'system') root.removeAttribute('data-theme');
        else root.setAttribute('data-theme', current);
        try { localStorage.setItem('campus-scheme', current); } catch (e) { /* private mode */ }
        paint();
      });
    });
    paint();
  }

  /* Search suggestions */
  function initSuggest() {
    var form = document.querySelector('form[data-search]');
    var input = form && form.querySelector('[data-search-input]');
    var panel = form && form.querySelector('[data-suggest]');
    if (!input || !panel) return;

    var timer = 0;
    var ctrl = null;
    var active = -1;
    var seq = 0;
    panel.id = panel.id || 'campus-suggest';
    panel.setAttribute('role', 'listbox');
    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-controls', panel.id);
    input.setAttribute('aria-expanded', 'false');

    function rows() { return panel.querySelectorAll('a[role="option"]'); }

    function close() {
      panel.hidden = true;
      input.setAttribute('aria-expanded', 'false');
      input.removeAttribute('aria-activedescendant');
      active = -1;
    }

    function select(i) {
      var list = rows();
      list.forEach(function (a) { a.setAttribute('aria-selected', 'false'); });
      active = i;
      if (i >= 0 && list[i]) {
        list[i].setAttribute('aria-selected', 'true');
        input.setAttribute('aria-activedescendant', list[i].id);
        list[i].scrollIntoView({ block: 'nearest' });
      } else {
        input.removeAttribute('aria-activedescendant');
      }
    }

    function allUrl(q) {
      var u = new URL(form.getAttribute('action') || location.pathname, location.href);
      new FormData(form).forEach(function (v, k) { if (typeof v === 'string') u.searchParams.set(k, v); });
      u.searchParams.set('sPattern', q);
      return u.href;
    }

    function fill(tpl, q) { return tpl.replace('%s', q); }

    function render(q, listings) {
      panel.textContent = '';
      var n = 0;
      if (!listings.length) {
        panel.appendChild(el('p', 'sg-h', fill(T.noMatch, q)));
      } else {
        panel.appendChild(el('p', 'sg-h', T.products));
        listings.forEach(function (l) {
          var href = safeUrl(l.url);
          if (!href) return;
          var a = el('a');
          a.href = href;
          a.id = panel.id + '-' + n++;
          a.setAttribute('role', 'option');
          a.setAttribute('aria-selected', 'false');
          var img = el('img');
          img.alt = '';
          img.width = 40;
          img.height = 40;
          img.loading = 'lazy';
          var th = l.thumbnail ? safeUrl(l.thumbnail) : '';
          if (th) img.src = th;
          var box = el('span');
          box.appendChild(el('b', '', String(l.title || '')));
          var meta = [l.price, l.place].filter(Boolean).join(' · ');
          if (meta) box.appendChild(el('small', 'num', meta));
          a.appendChild(img);
          a.appendChild(box);
          panel.appendChild(a);
        });
        var all = el('a');
        all.href = allUrl(q);
        all.id = panel.id + '-' + n;
        all.setAttribute('role', 'option');
        all.setAttribute('aria-selected', 'false');
        all.appendChild(el('span', '', fill(T.seeAll, q)));
        panel.appendChild(all);
      }
      active = -1;
      panel.hidden = false;
      input.setAttribute('aria-expanded', 'true');
    }

    function run() {
      var q = input.value.trim();
      if (ctrl) ctrl.abort();
      if (q.length < 3 || typeof window.campusApi !== 'function') { close(); return; }
      ctrl = new AbortController();
      var mine = ++seq;
      window.campusApi('search/suggest', { q: q, limit: 6 }, ctrl.signal).then(function (body) {
        if (mine !== seq || !body || !body.data) return;
        render(q, Array.isArray(body.data.listings) ? body.data.listings : []);
      });
    }

    input.addEventListener('input', function () {
      clearTimeout(timer);
      timer = setTimeout(run, 150);
    });
    input.addEventListener('focus', function () {
      if (input.value.trim().length >= 3 && panel.children.length) {
        panel.hidden = false;
        input.setAttribute('aria-expanded', 'true');
      }
    });
    input.addEventListener('keydown', function (e) {
      var list = rows();
      if (e.key === 'Escape') {
        if (!panel.hidden) { close(); e.preventDefault(); }
      } else if ((e.key === 'ArrowDown' || e.key === 'ArrowUp') && list.length) {
        e.preventDefault();
        if (panel.hidden) { panel.hidden = false; input.setAttribute('aria-expanded', 'true'); }
        var next = e.key === 'ArrowDown' ? active + 1 : active - 1;
        if (next >= list.length) next = -1;
        if (next < -1) next = list.length - 1;
        select(next);
      } else if (e.key === 'Enter' && active >= 0 && !panel.hidden && list[active]) {
        e.preventDefault();
        location.href = list[active].href;
      }
    });
    panel.addEventListener('mousedown', function (e) { e.preventDefault(); });
    form.addEventListener('focusout', function (e) {
      if (!e.relatedTarget || !form.contains(e.relatedTarget)) close();
    });
    form.addEventListener('submit', function () { clearTimeout(timer); seq++; if (ctrl) ctrl.abort(); close(); });
  }

  /* Phone search: the icon opens the header field and focuses it. Escape or the icon again closes it. */
  function initSearchToggle() {
    var btn = document.querySelector('[data-search-toggle]');
    var form = document.querySelector('form[data-search]');
    var header = form && form.closest('.site-header');
    var input = form && form.querySelector('[data-search-input]');
    if (!btn || !header || !input) return;
    btn.setAttribute('role', 'button');

    function set(open, back) {
      header.classList.toggle('is-searching', open);
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open) input.focus();
      else if (back) btn.focus();
    }

    btn.addEventListener('click', function (e) {
      e.preventDefault();
      set(!header.classList.contains('is-searching'));
    });
    btn.addEventListener('keydown', function (e) {
      if (e.key === ' ') { e.preventDefault(); set(!header.classList.contains('is-searching')); }
    });
    input.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !e.defaultPrevented && header.classList.contains('is-searching')) { e.preventDefault(); set(false, true); }
    });
    form.addEventListener('focusout', function (e) {
      if (e.relatedTarget && !form.contains(e.relatedTarget) && e.relatedTarget !== btn) set(false);
    });
  }

  /* Explore menu: a button that opens the list of topics. Escape or a click outside closes it. */
  function initExplore() {
    var btn = document.querySelector('[data-explore-toggle]');
    var panel = document.querySelector('[data-explore]');
    if (!btn || !panel) return;

    function set(open, back) {
      panel.hidden = !open;
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (!open && back) btn.focus();
    }

    btn.addEventListener('click', function () { set(panel.hidden); });
    document.addEventListener('click', function (e) {
      if (!panel.hidden && !panel.contains(e.target) && !btn.contains(e.target)) set(false);
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !panel.hidden) set(false, true);
    });
    panel.addEventListener('focusout', function (e) {
      if (!panel.hidden && e.relatedTarget && !panel.contains(e.relatedTarget) && e.relatedTarget !== btn) set(false);
    });
  }

  /* Account menu: closes on a click outside, on Escape and after a link is chosen. */
  function initAccount() {
    var box = document.querySelector('[data-acct]');
    if (!box) return;
    document.addEventListener('click', function (e) {
      if (box.open && !box.contains(e.target)) box.open = false;
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && box.open) {
        box.open = false;
        var s = box.querySelector('summary');
        if (s) s.focus();
      }
    });
  }

  /* On a phone the account tabs scroll sideways; bring the current one into view. */
  function initAccountTabs() {
    var on = document.querySelector('.acct-nav a.on, .oe-account-nav [aria-current]');
    var row = on && (on.closest('.acct-nav') || on.closest('ul'));
    if (!row || row.scrollWidth <= row.clientWidth) return;
    var gap = on.offsetLeft - row.offsetLeft - 16;
    if (gap > 0) row.scrollLeft = gap;
  }

  function init() {
    loadText();
    initScheme();
    initSuggest();
    initSearchToggle();
    initExplore();
    initAccount();
    initAccountTabs();
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();

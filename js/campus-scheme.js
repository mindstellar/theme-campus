/*
 * Readable copy of the inline script in common/head.php that applies the saved scheme before first paint.
 * "system" and an empty value keep the owner default already set on <html>.
 */
(function () {
  try {
    var v = localStorage.getItem('campus-scheme');
    if (v === 'light' || v === 'dark') {
      document.documentElement.setAttribute('data-theme', v);
    } else if (v === 'system') {
      document.documentElement.removeAttribute('data-theme');
    }
  } catch (e) {}
})();

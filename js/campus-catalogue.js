/*
 * Campus catalogue: the sort list opens its page. The filters and pages are plain links.
 */
(function () {
  'use strict';

  var sort = document.querySelector('[data-sort]');
  if (sort) sort.addEventListener('change', function () { location.href = sort.value; });

  /* On a phone the topic row scrolls sideways; bring the current topic into view */
  var on = document.querySelector('.chips [aria-current]');
  if (on && on.scrollIntoView) on.scrollIntoView({ block: 'nearest', inline: 'center' });
})();

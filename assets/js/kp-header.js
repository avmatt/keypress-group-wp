/**
 * Spec 04: floating island header.
 *
 * Adds `kp-header--floating` to the header once the 1px sentinel 24px down
 * the page scrolls out of view, and removes it when it comes back.
 * Without IntersectionObserver the header simply stays a full-width bar.
 */
(function () {
	'use strict';

	var header = document.getElementById('kp-header');
	var sentinel = document.getElementById('kp-header-sentinel');

	if (!header || !sentinel || !('IntersectionObserver' in window)) {
		return;
	}

	new IntersectionObserver(function (entries) {
		var entry = entries[entries.length - 1];
		var floating = !entry.isIntersecting && entry.boundingClientRect.top < 0;
		header.classList.toggle('kp-header--floating', floating);
	}).observe(sentinel);
})();

/**
 * Mobile menu: close it when a link in it jumps within the current page
 * (e.g. "Discuss Your Project" -> /contact/#start while on /contact/).
 * The page doesn't reload, so otherwise the open menu keeps covering the
 * target. Uses Bootstrap's own toggler, so aria-expanded stays right.
 */
(function () {
	'use strict';

	var menu = document.getElementById('navbar-menu');
	var toggler = document.querySelector('[data-target="#navbar-menu"]');

	if (!menu || !toggler) {
		return;
	}

	menu.addEventListener('click', function (e) {
		var link = e.target.closest ? e.target.closest('a[href*="#"]') : null;
		if (!link || !menu.classList.contains('show') || !link.hash) {
			return;
		}
		if (link.pathname.replace(/\/$/, '') === window.location.pathname.replace(/\/$/, '') && link.host === window.location.host) {
			toggler.click();
		}
	});
})();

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

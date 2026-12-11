/**
 * Scroll reveal (spec 03).
 *
 * Elements marked [data-kp-reveal] / .kp-reveal, and the direct children of
 * [data-kp-reveal-group] / .kp-reveal-group, fade and rise in once as they reach
 * the screen. Only elements below the fold on load are ever hidden; anything
 * already on screen (or above it) is left alone. Does nothing without
 * html.kp-js, IntersectionObserver, or with prefers-reduced-motion.
 */
(function () {
	'use strict';

	var root = document.documentElement;

	if (!root.classList.contains('kp-js') || !('IntersectionObserver' in window)) {
		return;
	}
	if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
		return;
	}

	var PENDING = 'kp-reveal-pending';
	var IN = 'kp-reveal-in';
	var DURATION = 700;
	var STAGGER = 90;
	var THRESHOLD = 0.15;
	var SKIP = 'header, footer, form, .kp-header, .kp-mobile-bar, .wp-block-cover';
	var FIELDS = 'form, input, select, textarea, script, iframe';

	var groupOf = new Map(); // target -> its group parent (null for single items)

	function add(el, group) {
		if (groupOf.has(el) || el.closest(SKIP) || el.matches(FIELDS) || el.querySelector(FIELDS)) {
			return;
		}
		groupOf.set(el, group);
	}

	Array.prototype.forEach.call(document.querySelectorAll('[data-kp-reveal], .kp-reveal'), function (el) {
		add(el, null);
	});
	Array.prototype.forEach.call(document.querySelectorAll('[data-kp-reveal-group], .kp-reveal-group'), function (group) {
		Array.prototype.forEach.call(group.children, function (child) {
			add(child, group);
		});
	});

	// One animation per spot: drop targets that sit inside another target.
	var targets = [];
	groupOf.forEach(function (group, el) {
		for (var p = el.parentElement; p; p = p.parentElement) {
			if (groupOf.has(p)) {
				return;
			}
		}
		targets.push(el);
	});

	if (!targets.length) {
		return;
	}

	function reveal(els) {
		// Stagger only the items of one group that come in together.
		var counts = new Map();
		els.sort(function (a, b) {
			return a.compareDocumentPosition(b) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1;
		});
		els.forEach(function (el) {
			var group = groupOf.get(el);
			var i = 0;
			if (group) {
				i = counts.get(group) || 0;
				counts.set(group, i + 1);
			}
			el.style.setProperty('--kp-i', i);
			el.classList.add(IN);
			el.classList.remove(PENDING);
			// Drop the transition afterwards, so the element's own transitions work again.
			window.setTimeout(function () {
				el.classList.remove(IN);
				el.style.removeProperty('--kp-i');
			}, DURATION + i * STAGGER + 100);
		});
	}

	function onIntersect(entries, observer) {
		var ready = [];
		entries.forEach(function (entry) {
			if (entry.isIntersecting) {
				observer.unobserve(entry.target);
				ready.push(entry.target);
			}
		});
		if (ready.length) {
			reveal(ready);
		}
	}

	var options = { threshold: THRESHOLD, rootMargin: '0px 0px -5% 0px' };
	var observer = new IntersectionObserver(onIntersect, options);
	// Elements too tall to ever be 15% on screen reveal as soon as they enter.
	var tallObserver = new IntersectionObserver(onIntersect, { threshold: 0, rootMargin: options.rootMargin });

	var viewport = window.innerHeight || root.clientHeight;
	var pending = [];

	// Read every position first, then write, so this costs one layout.
	var rects = targets.map(function (el) {
		return el.getBoundingClientRect();
	});
	targets.forEach(function (el, n) {
		var rect = rects[n];
		// On screen or above it on load (or not rendered): leave visible, no animation.
		if (rect.top < viewport || (rect.width === 0 && rect.height === 0)) {
			return;
		}
		el.classList.add(PENDING);
		pending.push(el);
		(rect.height * THRESHOLD > viewport * 0.9 ? tallObserver : observer).observe(el);
	});

	// Printing never shows hidden content.
	window.addEventListener('beforeprint', function () {
		pending.forEach(function (el) {
			el.classList.remove(PENDING);
		});
		observer.disconnect();
		tallObserver.disconnect();
	});
})();

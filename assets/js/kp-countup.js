/**
 * Count-up numbers (spec 05), generic: any section can use it.
 *
 * Markup: an element whose text is already the FINAL value (for SEO, no-JS
 * and screen readers), with
 *
 *   data-kp-count-to="77"         final number (required; decimals allowed: 4.5)
 *   data-kp-count-prefix="$"      optional text before the number
 *   data-kp-count-suffix="%"      optional text after the number
 *   data-kp-count-duration="1300" optional, in ms (default 1300)
 *
 * Numbers inside an element with [data-kp-countup] start together the first
 * time that element is 60% visible (or set a ratio: data-kp-countup="0.4");
 * a number with no such ancestor starts on its own. Each counts once, from 0
 * with an ease-out cubic. A value of 0 doesn't animate.
 *
 * The counting element should be aria-hidden with the final value in
 * visually hidden text next to it, be inline-block, and use tabular numbers;
 * the script fixes its width at the final value's width.
 *
 * No-JS, no IntersectionObserver or prefers-reduced-motion: the final
 * numbers simply stay as they are.
 */
(function () {
	'use strict';

	var DEFAULT_RATIO = 0.6;
	var DEFAULT_DURATION = 1300;

	if (!('IntersectionObserver' in window) || !window.requestAnimationFrame) {
		return;
	}

	var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)');
	if (reduceMotion && reduceMotion.matches) {
		return;
	}

	function decimalsOf(raw) {
		var dot = raw.indexOf('.');
		return dot === -1 ? 0 : Math.min(2, raw.slice(dot + 1).replace(/0+$/, '').length);
	}

	function formatter(decimals) {
		if (window.Intl && Intl.NumberFormat) {
			var nf = new Intl.NumberFormat('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
			return nf.format;
		}
		return function (n) { return n.toFixed(decimals); };
	}

	function easeOutCubic(p) {
		return 1 - Math.pow(1 - p, 3);
	}

	/**
	 * Fix the element's width at the final value's width, so nothing around
	 * it moves while it counts and there is no gap once it's done. Fonts
	 * without tabular figures (Raleway from Google Fonts ignores
	 * tabular-nums) make some frames a pixel or two wider; that spills into
	 * the space after the number instead of pushing anything. The element
	 * should be display: inline-block (or block).
	 */
	function lockWidth(el) {
		el.style.width = '';
		var width = el.getBoundingClientRect().width;
		if (width) {
			el.style.width = Math.ceil(width) + 'px';
		}
	}

	function count(el) {
		if (el.kpCounted) {
			return;
		}
		el.kpCounted = true;

		var raw = (el.getAttribute('data-kp-count-to') || '').trim();
		var to = parseFloat(raw);
		if (!isFinite(to) || to <= 0) {
			return;
		}

		var prefix = el.getAttribute('data-kp-count-prefix') || '';
		var suffix = el.getAttribute('data-kp-count-suffix') || '';
		var duration = parseInt(el.getAttribute('data-kp-count-duration'), 10) || DEFAULT_DURATION;
		var decimals = decimalsOf(raw);
		var format = formatter(decimals);
		var final = el.textContent;
		var factor = Math.pow(10, decimals);
		var start = null;

		lockWidth(el);

		function frame(now) {
			if (start === null) {
				start = now;
			}
			var p = Math.min(1, (now - start) / duration);
			if (p < 1) {
				el.textContent = prefix + format(Math.round(to * easeOutCubic(p) * factor) / factor) + suffix;
				window.requestAnimationFrame(frame);
			} else {
				el.textContent = final; // exactly what the server rendered
			}
		}

		el.textContent = prefix + format(0) + suffix;
		window.requestAnimationFrame(frame);
	}

	function ratioOf(trigger) {
		var r = parseFloat(trigger.getAttribute('data-kp-countup'));
		return r > 0 && r <= 1 ? r : DEFAULT_RATIO;
	}

	function init() {
		var numbers = document.querySelectorAll('[data-kp-count-to]');
		if (!numbers.length) {
			return;
		}

		// Group numbers by the element that triggers them.
		var triggers = [];
		var groups = [];
		Array.prototype.forEach.call(numbers, function (el) {
			var trigger = el.closest('[data-kp-countup]') || el;
			var i = triggers.indexOf(trigger);
			if (i === -1) {
				triggers.push(trigger);
				groups.push([el]);
			} else {
				groups[i].push(el);
			}
		});

		// Reserve the counting width up front, once the web font is in, so it
		// doesn't change when counting starts (count() locks it again anyway).
		var lockAll = function () {
			Array.prototype.forEach.call(numbers, function (el) {
				if (!el.kpCounted) {
					lockWidth(el);
				}
			});
		};
		if (document.fonts && document.fonts.ready) {
			document.fonts.ready.then(lockAll);
		} else {
			lockAll();
		}

		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (entry) {
				var trigger = entry.target;
				var ratio = ratioOf(trigger);
				// A trigger taller than the screen can't reach the ratio: count
				// once it fills that share of the viewport instead.
				var fills = entry.intersectionRect.height >= window.innerHeight * ratio;
				if (!entry.isIntersecting || (entry.intersectionRatio < ratio && !fills)) {
					return;
				}
				io.unobserve(trigger);
				groups[triggers.indexOf(trigger)].forEach(count);
			});
		}, { threshold: [0, 0.1, 0.2, 0.3, 0.4, 0.5, 0.6, 0.7, 0.8, 0.9, 1] });

		triggers.forEach(function (trigger) {
			io.observe(trigger);
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();

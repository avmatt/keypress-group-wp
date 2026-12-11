/**
 * Spec 02: Services "shelf" mega menu.
 *
 * Toggles `kp-mega--open` on li[data-kp-mega] (markup: KP_Mega_Walker) and
 * keeps the button's aria-expanded in step. The animation is CSS
 * (assets/css/kp-shelf.css); this file only decides when.
 *
 * - Click on the button opens or closes it (desktop and the mobile accordion).
 * - Desktop, with a mouse: hover intent, 150ms to open, 300ms grace to close.
 *   A click while hover has it open keeps it open (it was meant to open it).
 * - Never starts opening before a close has finished: an open asked for
 *   while closing waits for the close to end.
 * - Closes on Esc (focus back to the button), and on desktop on a press
 *   outside (pointerdown, so taps count on iOS), focus leaving it, or another shelf opening.
 */
(function () {
	'use strict';

	var items = document.querySelectorAll('[data-kp-mega]');
	if (!items.length || !window.matchMedia) {
		return;
	}

	var OPEN_DELAY = 150;
	var CLOSE_GRACE = 300;
	var desktop = window.matchMedia('(min-width: 992px)');
	var reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
	var shelves = [];

	/** Length of the close animation, from the CSS, in ms. */
	function closeDuration() {
		if (reduced.matches) {
			return 0;
		}
		var value = window.getComputedStyle(document.documentElement).getPropertyValue('--kp-shelf-close').trim();
		var ms = parseFloat(value) * (/ms$/.test(value) ? 1 : 1000);
		return isNaN(ms) ? 350 : ms;
	}

	function onChange(query, callback) {
		if (query.addEventListener) {
			query.addEventListener('change', callback);
		} else if (query.addListener) {
			query.addListener(callback);
		}
	}

	function Shelf(li) {
		var button = li.querySelector('.kp-mega__toggle');
		if (!button) {
			return;
		}

		var self = this;
		var state = 'closed'; // closed | open | closing
		var source = null;    // what opened it: 'hover' | 'click'
		var pending = null;   // an open asked for while closing
		var hoverTimer = 0;
		var leaveTimer = 0;
		var closeTimer = 0;
		var pointerInside = false;

		function clearTimers() {
			clearTimeout(hoverTimer);
			clearTimeout(leaveTimer);
			hoverTimer = leaveTimer = 0;
		}

		function open(by) {
			clearTimers();
			if (state === 'open') {
				if (by === 'click') {
					source = 'click';
				}
				return;
			}
			if (state === 'closing') {
				pending = by;
				return;
			}

			shelves.forEach(function (other) {
				if (other !== self) {
					other.close(true);
				}
			});

			state = 'open';
			source = by;
			li.classList.add('kp-mega--open');
			button.setAttribute('aria-expanded', 'true');
		}

		function finishClose() {
			clearTimeout(closeTimer);
			state = 'closed';
			if (pending) {
				var by = pending;
				pending = null;
				open(by);
			}
		}

		function close(instant) {
			clearTimers();
			pending = null;
			if (state === 'closing' && instant) {
				finishClose();
				return;
			}
			if (state !== 'open') {
				return;
			}

			state = 'closing';
			source = null;
			li.classList.remove('kp-mega--open');
			button.setAttribute('aria-expanded', 'false');
			closeTimer = setTimeout(finishClose, instant ? 0 : closeDuration());
		}

		this.close = close;
		this.isOpen = function () {
			return state === 'open';
		};

		button.addEventListener('click', function () {
			if (state === 'open' && source === 'hover') {
				source = 'click';
			} else if (state === 'open') {
				close();
			} else {
				open('click');
			}
		});

		// Hover intent: mouse only, desktop only.
		li.addEventListener('pointerenter', function (e) {
			if (e.pointerType !== 'mouse' || !desktop.matches) {
				return;
			}
			clearTimeout(leaveTimer);
			if (state === 'open' || hoverTimer) {
				return;
			}
			hoverTimer = setTimeout(function () {
				hoverTimer = 0;
				open('hover');
			}, OPEN_DELAY);
		});

		li.addEventListener('pointerleave', function (e) {
			if (e.pointerType !== 'mouse' || !desktop.matches) {
				return;
			}
			clearTimeout(hoverTimer);
			hoverTimer = 0;
			if (pending === 'hover') {
				pending = null;
			}
			if (state === 'open' && source === 'hover') {
				leaveTimer = setTimeout(function () {
					if (source === 'hover') {
						close();
					}
				}, CLOSE_GRACE);
			}
		});

		// A press on a blank part of the panel moves focus to <body>; that is not
		// "focus leaving the panel".
		li.addEventListener('pointerdown', function () {
			pointerInside = true;
		});
		document.addEventListener('pointerup', function () {
			setTimeout(function () {
				pointerInside = false;
			}, 0);
		});

		li.addEventListener('focusout', function () {
			setTimeout(function () {
				if (desktop.matches && state === 'open' && !pointerInside && !li.contains(document.activeElement)) {
					close();
				}
			}, 0);
		});

		// pointerdown, not click: iOS Safari sends no click for a tap on
		// content that isn't clickable, so a tap outside would never close it.
		document.addEventListener('pointerdown', function (e) {
			if (desktop.matches && state === 'open' && !li.contains(e.target)) {
				close();
			}
		});

		document.addEventListener('keydown', function (e) {
			if ((e.key === 'Escape' || e.key === 'Esc') && state === 'open') {
				var hadFocus = li.contains(document.activeElement);
				close();
				if (hadFocus) {
					button.focus();
				}
			}
		});

		shelves.push(this);
	}

	Array.prototype.forEach.call(items, function (li) {
		new Shelf(li);
	});

	// Switching between the shelf and the accordion: start closed.
	onChange(desktop, function () {
		shelves.forEach(function (shelf) {
			shelf.close(true);
		});
	});
})();

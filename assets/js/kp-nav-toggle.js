/**
 * Mobile menu toggle (below 992px). Replaces Bootstrap's collapse plugin, so
 * the theme no longer needs jQuery or Bootstrap's JS. Uses Bootstrap's own
 * CSS classes (.collapse, .collapsing, .show), so the 0.35s height animation
 * and its reduced-motion behaviour stay the same.
 *
 * Markup: <button data-kp-toggle data-target="#id" aria-controls="id"
 * aria-expanded="false"> and <div id="id" class="collapse">.
 */
(function () {
	'use strict';

	var toggler = document.querySelector('[data-kp-toggle][data-target]');
	var menu = toggler ? document.querySelector(toggler.getAttribute('data-target')) : null;

	if (!menu) {
		return;
	}

	var busy = false;

	function isOpen() {
		return menu.classList.contains('show');
	}

	// Run done() when the height transition ends, or at once if there is none
	// (reduced motion, or the menu is not displayed).
	function afterTransition(done) {
		var style = window.getComputedStyle(menu);
		var ms = (parseFloat(style.transitionDuration) || 0) * 1000 + (parseFloat(style.transitionDelay) || 0) * 1000;
		if (!ms) {
			done();
			return;
		}
		var finished = false;
		function finish() {
			if (finished) {
				return;
			}
			finished = true;
			menu.removeEventListener('transitionend', onEnd);
			done();
		}
		function onEnd(e) {
			if (e.target === menu) {
				finish();
			}
		}
		menu.addEventListener('transitionend', onEnd);
		window.setTimeout(finish, ms + 50);
	}

	function show() {
		busy = true;
		menu.classList.remove('collapse');
		menu.classList.add('collapsing');
		menu.style.height = '0px';
		toggler.setAttribute('aria-expanded', 'true');
		toggler.classList.remove('collapsed');
		// Next frame, so the browser sees the 0 height before animating.
		window.requestAnimationFrame(function () {
			menu.style.height = menu.scrollHeight + 'px';
			afterTransition(function () {
				menu.classList.remove('collapsing');
				menu.classList.add('collapse', 'show');
				menu.style.height = '';
				busy = false;
			});
		});
	}

	function hide() {
		busy = true;
		menu.style.height = menu.getBoundingClientRect().height + 'px';
		void menu.offsetHeight; // Reflow, so the height change animates.
		menu.classList.add('collapsing');
		menu.classList.remove('collapse', 'show');
		toggler.setAttribute('aria-expanded', 'false');
		toggler.classList.add('collapsed');
		menu.style.height = '';
		afterTransition(function () {
			menu.classList.remove('collapsing');
			menu.classList.add('collapse');
			busy = false;
		});
	}

	toggler.addEventListener('click', function () {
		if (busy) {
			return;
		}
		if (isOpen()) {
			hide();
		} else {
			show();
		}
	});

	// Escape closes the open menu and returns focus to the button. Capture
	// phase, so this runs before the Services panel's own Escape handler: when
	// a panel is open inside the menu, Escape closes only that panel.
	document.addEventListener('keydown', function (e) {
		if (('Escape' !== e.key && 'Esc' !== e.key) || !isOpen() || busy || toggler.offsetParent === null) {
			return;
		}
		if (menu.querySelector('[aria-expanded="true"]')) {
			return;
		}
		if (menu.contains(document.activeElement) || document.activeElement === toggler) {
			hide();
			toggler.focus();
		}
	}, true);
})();

/**
 * Spec 06: mobile action bar.
 *
 * The bar is in the page from the start (visible without JS). With JS
 * (body.js-enabled) the CSS keeps it off-screen until this script adds
 * `kp-mbar--shown`, once the visitor has scrolled 200px; it stays after that.
 * `kp-mbar--hidden` takes it away again while the mobile menu is open or a
 * text field has focus (the on-screen keyboard would cover it anyway).
 */
(function () {
	'use strict';

	var bar = document.getElementById('kp-mbar');
	if (!bar) {
		return;
	}

	var THRESHOLD = 200;
	var toggler = document.querySelector('.kp-header__toggler');
	var TEXT_FIELD = 'textarea, [contenteditable=""], [contenteditable="true"], ' +
		'input:not([type="checkbox"]):not([type="radio"]):not([type="button"]):not([type="submit"])' +
		':not([type="reset"]):not([type="range"]):not([type="color"]):not([type="file"])' +
		':not([type="image"]):not([type="hidden"])';

	// --- Appear after 200px of scrolling ---
	var ticking = false;

	function reveal() {
		ticking = false;
		if (window.pageYOffset > THRESHOLD) {
			bar.classList.add('kp-mbar--shown');
			window.removeEventListener('scroll', onScroll);
		}
	}

	function onScroll() {
		if (!ticking) {
			ticking = true;
			window.requestAnimationFrame(reveal);
		}
	}

	window.addEventListener('scroll', onScroll, { passive: true });
	reveal(); // A reload or back/forward can land mid-page.

	// --- Hide while the menu is open or a text field has focus ---
	function textFieldFocused() {
		var el = document.activeElement;
		return !!(el && el !== document.body && el.matches && el.matches(TEXT_FIELD));
	}

	function menuOpen() {
		return !!(toggler && toggler.getAttribute('aria-expanded') === 'true');
	}

	function update() {
		bar.classList.toggle('kp-mbar--hidden', menuOpen() || textFieldFocused());
	}

	document.addEventListener('focusin', update);
	// On focusout, activeElement is still the old field; check once focus has moved.
	document.addEventListener('focusout', function () {
		window.setTimeout(update, 0);
	});

	if (toggler && 'MutationObserver' in window) {
		new MutationObserver(update).observe(toggler, { attributes: true, attributeFilter: ['aria-expanded'] });
	}

	update();
})();

/**
 * Spec 06: click events for GTM.
 *
 * - Every tel: link on the site pushes { event: 'kp_call_click', location }.
 * - Any element with data-kp-event pushes that event name with its location.
 *
 * location comes from data-kp-location if set, otherwise from where the link
 * sits: 'header', 'footer' or 'content'. One delegated listener, so links
 * added later (block content, HubSpot, etc.) are covered too.
 * Pushes only when window.dataLayer exists; never blocks the click.
 */
(function () {
	'use strict';

	function locationOf(el) {
		var explicit = el.getAttribute('data-kp-location');
		if (explicit) {
			return explicit;
		}
		if (el.closest('#kp-header')) {
			return 'header';
		}
		if (el.closest('#footer')) {
			return 'footer';
		}
		return 'content';
	}

	document.addEventListener('click', function (e) {
		var target = e.target;
		if (!target || !target.closest || !window.dataLayer || typeof window.dataLayer.push !== 'function') {
			return;
		}

		var el = target.closest('a[href^="tel:" i], [data-kp-event]');
		if (!el) {
			return;
		}

		var event = el.getAttribute('data-kp-event');
		if (!event) {
			event = 'kp_call_click';
		}

		window.dataLayer.push({ event: event, location: locationOf(el) });
	}, true);
})();

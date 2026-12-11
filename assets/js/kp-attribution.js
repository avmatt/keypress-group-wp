/**
 * Attribution for lead forms (spec 07), on every page.
 *
 * On the first page view of a browser session, remember the landing page,
 * the referrer (only from another site) and any utm_* / gclid in
 * sessionStorage ("kp_attr"), so they survive navigating to the form. Later page views only fill in campaign
 * values that are still empty (first touch wins).
 *
 * Read it with window.kpAttribution() (kp-project-form.js does).
 */
(function () {
	'use strict';

	var KEY = 'kp_attr';
	var PARAMS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid'];

	function fromUrl() {
		var out = {};
		var search;
		try {
			search = new URLSearchParams(window.location.search);
		} catch (e) {
			return out;
		}
		PARAMS.forEach(function (p) {
			var v = search.get(p);
			if (v) {
				out[p] = v.slice(0, 500);
			}
		});
		return out;
	}

	function read() {
		try {
			return JSON.parse(window.sessionStorage.getItem(KEY)) || null;
		} catch (e) {
			return null;
		}
	}

	function write(data) {
		try {
			window.sessionStorage.setItem(KEY, JSON.stringify(data));
		} catch (e) {
			// Private mode or storage full: the form falls back to this page's URL.
		}
	}

	var stored = read();
	var current = fromUrl();

	// Only an outside referrer says where the visit came from.
	function externalReferrer() {
		try {
			var ref = document.referrer ? new URL(document.referrer) : null;
			return ref && ref.host !== window.location.host ? document.referrer.slice(0, 1000) : '';
		} catch (e) {
			return '';
		}
	}

	if (!stored) {
		stored = {
			landing_page: window.location.href.slice(0, 1000),
			referrer: externalReferrer()
		};
	}
	PARAMS.forEach(function (p) {
		if (!stored[p] && current[p]) {
			stored[p] = current[p];
		}
	});
	write(stored);

	window.kpAttribution = function () {
		return read() || stored;
	};
})();

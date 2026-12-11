/**
 * Guided project form (spec 07): template-parts/project-form.php.
 *
 * Turns the single-page form into three steps: progress bar, Back/Next,
 * inline errors announced through an aria-live region, and a submit without
 * reload. Then either a confirmation in place (focus moves to its heading)
 * or, when the form is set to it, the thank-you page.
 *
 * - Next on step 1 stays aria-disabled until an option is picked (no
 *   auto-advance). Steps slide in (CSS); reduced motion: no slide.
 * - Fresh nonce from admin-ajax on first interaction (cached pages hold old ones).
 * - Hidden attribution fields from sessionStorage (kp-attribution.js).
 * - dataLayer: { event: 'kp_form_step', step } once per step when shown;
 *   { event: 'generate_lead', form: 'project', need } once per submission.
 *
 * - On a page holding the form, links to /contact/#start jump to it.
 *
 * Without this script the form is a plain single page with a normal submit.
 */
(function () {
	'use strict';

	var NAME_EMAIL_MSG = 'Add your name and a valid work email so we can reply.';
	var NETWORK_MSG = "We couldn't reach our server. Check your connection and try again, or call us at 1-855-574-7687.";

	function push(data) {
		if (window.dataLayer && typeof window.dataLayer.push === 'function') {
			window.dataLayer.push(data);
			return true;
		}
		return false;
	}

	function attribution() {
		if (typeof window.kpAttribution === 'function') {
			return window.kpAttribution() || {};
		}
		var out = { landing_page: window.location.href, referrer: document.referrer || '' };
		try {
			var s = new URLSearchParams(window.location.search);
			['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid'].forEach(function (p) {
				if (s.get(p)) {
					out[p] = s.get(p);
				}
			});
		} catch (e) { /* old browser: leave empty */ }
		return out;
	}

	function init(root) {
		var form = root.querySelector('.kp-pf__form');
		if (!form || form.hidden) {
			return; // Already sent (no-JS confirmation is showing).
		}

		var steps = Array.prototype.slice.call(form.querySelectorAll('.kp-pf__step'));
		var progress = form.querySelector('.kp-pf__progress');
		var bars = progress ? progress.querySelectorAll('i') : [];
		var alertBox = form.querySelector('[data-kp-pf-alert]');
		var back = form.querySelector('[data-kp-pf-back]');
		var next = form.querySelector('[data-kp-pf-next]');
		var submit = form.querySelector('[data-kp-pf-submit]');
		var done = root.querySelector('[data-kp-pf-done]');
		var current = 1;
		var seen = {};
		var sending = false;
		var sent = false;
		var token = null;
		var startedSet = false;

		root.classList.add('kp-pf--js');
		form.noValidate = true;
		if (progress) {
			progress.hidden = false;
		}

		// Attribution: the session's first values win over this page's.
		var attr = attribution();
		Array.prototype.forEach.call(form.querySelectorAll('[data-kp-attr]'), function (input) {
			if (attr[input.name]) {
				input.value = attr[input.name];
			}
		});

		/* -- Fresh nonce ------------------------------------------------- */

		function getToken() {
			if (!token) {
				token = window.fetch(root.getAttribute('data-token-url'), { credentials: 'same-origin', cache: 'no-store' })
					.then(function (r) { return r.ok ? r.json() : null; })
					.then(function (t) {
						if (t && t.nonce) {
							form.elements._kpnonce.value = t.nonce;
							// Start time from the first interaction only: a refresh
							// after "expired" must not make a quick resend look like a bot.
							if (!startedSet) {
								startedSet = true;
								form.elements.kp_started.value = t.started;
							}
						}
					})
					.catch(function () { /* keep the page's nonce */ });
			}
			return token;
		}
		form.addEventListener('focusin', getToken, { once: true });
		form.addEventListener('change', getToken, { once: true });

		/* -- Errors ------------------------------------------------------ */

		function errorEl(field) {
			return form.querySelector('[data-kp-pf-error="' + field + '"]');
		}

		function fieldsFor(field) {
			return form.querySelectorAll('[name="' + field + '"]');
		}

		function setError(field, message) {
			var el = errorEl(field);
			var inputs = fieldsFor(field);
			if (el) {
				el.textContent = message || '';
				el.hidden = !message;
			}
			Array.prototype.forEach.call(inputs, function (input) {
				if (message) {
					input.setAttribute('aria-invalid', 'true');
					if (el) {
						input.setAttribute('aria-describedby', el.id);
					}
				} else {
					input.removeAttribute('aria-invalid');
					input.removeAttribute('aria-describedby');
				}
			});
		}

		// fieldErrors: the message repeats errors shown under the fields, so
		// it's for screen readers only; otherwise (server/network) it shows.
		function announce(message, fieldErrors) {
			alertBox.classList.toggle('kp-pf__alert--sr', !!fieldErrors);
			// Clear first so the same message is announced again.
			alertBox.textContent = '';
			window.setTimeout(function () {
				alertBox.textContent = message || '';
			}, 50);
		}

		function clearErrors() {
			['need', 'name', 'email'].forEach(function (f) { setError(f, ''); });
			alertBox.textContent = '';
		}

		/* -- Steps ------------------------------------------------------- */

		function needPicked() {
			return !!form.querySelector('[name="need"]:checked');
		}

		function updateNext() {
			if (current === 1) {
				next.setAttribute('aria-disabled', needPicked() ? 'false' : 'true');
			} else {
				next.removeAttribute('aria-disabled');
			}
		}

		function track(step) {
			if (!seen[step]) {
				seen[step] = true;
				push({ event: 'kp_form_step', step: step });
			}
		}

		function show(step, focus) {
			current = step;
			steps.forEach(function (fs) {
				var n = +fs.getAttribute('data-step');
				fs.hidden = n !== step;
				fs.classList.toggle('kp-pf__step--enter', n === step && focus);
			});
			Array.prototype.forEach.call(bars, function (bar, i) {
				bar.classList.toggle('is-on', i < step);
			});
			back.hidden = step === 1;
			next.hidden = step === 3;
			submit.hidden = step !== 3;
			updateNext();
			if (focus) {
				var legend = steps[step - 1].querySelector('.kp-pf__legend');
				if (legend) {
					legend.focus({ preventScroll: true });
					var top = root.getBoundingClientRect().top;
					if (top < 0) {
						root.scrollIntoView({ block: 'start', behavior: 'auto' });
					}
				}
				track(step);
			}
		}

		function goNext() {
			if (current === 1 && !needPicked()) {
				setError('need', 'Choose what we can help with.');
				announce('Choose what we can help with.', true);
				var first = form.querySelector('[name="need"]');
				if (first) {
					first.focus();
				}
				return;
			}
			setError('need', '');
			alertBox.textContent = '';
			show(current + 1, true);
		}

		next.addEventListener('click', goNext);
		back.addEventListener('click', function () {
			alertBox.textContent = '';
			show(current - 1, true);
		});

		form.addEventListener('change', function (e) {
			if (e.target.name === 'need') {
				setError('need', '');
				updateNext();
			}
		});

		// Fix an error as soon as the field is corrected.
		['name', 'email'].forEach(function (f) {
			var input = form.elements[f];
			input.addEventListener('input', function () {
				if (input.getAttribute('aria-invalid') === 'true' && validField(f)) {
					setError(f, '');
				}
			});
		});

		/* -- Submit ------------------------------------------------------ */

		function validField(f) {
			var v = (form.elements[f].value || '').trim();
			if (f === 'name') {
				return v !== '';
			}
			return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v);
		}

		function validate() {
			var bad = [];
			setError('name', validField('name') ? '' : 'Add your name so we know who to ask for.');
			setError('email', validField('email') ? '' : 'Add a valid work email so we can reply, like name@company.com.');
			['name', 'email'].forEach(function (f) {
				if (!validField(f)) {
					bad.push(f);
				}
			});
			return bad;
		}

		function stepOf(field) {
			return field === 'need' ? 1 : (field === 'system' || field === 'timeline' || field === 'message') ? 2 : 3;
		}

		function busy(on) {
			sending = on;
			submit.disabled = on;
			submit.setAttribute('aria-busy', on ? 'true' : 'false');
			if (on) {
				submit.setAttribute('data-label', submit.textContent);
				submit.textContent = 'Sending…';
			} else if (submit.getAttribute('data-label')) {
				submit.textContent = submit.getAttribute('data-label');
			}
		}

		function finish(result) {
			var need = (form.querySelector('[name="need"]:checked') || {}).value || '';

			if (!sent) {
				sent = true;
				var lead = { event: 'generate_lead', form: 'project', need: need };

				if (result.redirect) {
					var gone = false;
					var go = function () {
						if (!gone) {
							gone = true;
							window.location.assign(result.redirect);
						}
					};
					// Let GTM send the conversion before the page changes.
					lead.eventCallback = go;
					lead.eventTimeout = 1500;
					push(lead);
					window.setTimeout(go, 1600);
					return;
				}
				push(lead);
			}

			form.hidden = true;
			done.hidden = false;
			var heading = done.querySelector('.kp-pf__done-title');
			if (heading) {
				heading.focus({ preventScroll: true });
				if (root.getBoundingClientRect().top < 0) {
					root.scrollIntoView({ block: 'start' });
				}
			}
		}

		function fail(result, status) {
			busy(false);
			if (result && result.errors) {
				var first = null;
				Object.keys(result.errors).forEach(function (f) {
					setError(f, result.errors[f]);
					if (!first) {
						first = f;
					}
				});
				if (first && stepOf(first) !== current) {
					show(stepOf(first), false);
				}
				announce(result.message || NAME_EMAIL_MSG, true);
				var el = first && form.querySelector('[name="' + first + '"]');
				if (el) {
					el.focus();
				}
				return;
			}
			if (result && result.code === 'expired') {
				token = null; // Fetch a fresh nonce for the next try.
				getToken();
			}
			announce((result && result.message) || NETWORK_MSG);
		}

		form.addEventListener('submit', function (e) {
			e.preventDefault();

			// Enter on steps 1–2 moves on instead of submitting.
			if (current < 3) {
				goNext();
				return;
			}
			if (sending || sent) {
				return;
			}

			clearErrors();
			var bad = validate();
			if (!needPicked()) {
				setError('need', 'Choose what we can help with.');
				show(1, true);
				announce('Choose what we can help with.', true);
				return;
			}
			if (bad.length) {
				announce(NAME_EMAIL_MSG, true);
				form.elements[bad[0]].focus();
				return;
			}

			busy(true);
			var status = 0;

			Promise.resolve(getToken())
				.then(function () {
					var body = new FormData(form);
					body.append('kp_ajax', '1');
					// Not form.action: the hidden input named "action" shadows it.
					return window.fetch(form.getAttribute('action'), {
						method: 'POST',
						body: body,
						credentials: 'same-origin',
						headers: { Accept: 'application/json' }
					});
				})
				.then(function (r) {
					status = r.status;
					return r.json().catch(function () { return null; });
				})
				.then(function (result) {
					if (result && result.ok) {
						finish(result);
					} else {
						fail(result, status);
					}
				})
				.catch(function () {
					fail(null, 0);
				});
		});

		/* -- Start ------------------------------------------------------- */

		// A no-JS error round trip lands here with errors: start on that step.
		var serverError = form.querySelector('.kp-pf__error:not([hidden])');
		var startAt = serverError ? stepOf(serverError.getAttribute('data-kp-pf-error')) : 1;
		show(startAt, false);

		// Step 1 counts as shown once the form is on screen.
		if ('IntersectionObserver' in window) {
			var io = new IntersectionObserver(function (entries) {
				if (entries[0].isIntersecting) {
					io.disconnect();
					track(current);
				}
			}, { threshold: 0.5 });
			io.observe(root);
		} else {
			track(current);
		}
	}

	/*
	 * A page with the form on it (inline, or in the closing band): links to
	 * the form on Contact (/contact/#start: the header, mobile bar and hero
	 * buttons) jump to this one instead. Links with a ?need= answer keep
	 * going to Contact, where that answer is picked.
	 */
	function retargetLinks() {
		if (!document.getElementById('start') || /^\/contact\/?$/.test(window.location.pathname)) {
			return;
		}
		Array.prototype.forEach.call(document.querySelectorAll('a[href*="/contact/"]'), function (a) {
			var url;
			try {
				url = new URL(a.href, window.location.href);
			} catch (e) {
				return;
			}
			if (url.origin === window.location.origin && /^\/contact\/?$/.test(url.pathname) && !url.search && url.hash === '#start') {
				a.setAttribute('href', '#start');
			}
		});
	}

	function start() {
		retargetLinks();
		if (!window.fetch || !window.FormData || !window.Promise) {
			return; // Very old browser: the plain form works.
		}
		Array.prototype.forEach.call(document.querySelectorAll('[data-kp-pf]'), init);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();

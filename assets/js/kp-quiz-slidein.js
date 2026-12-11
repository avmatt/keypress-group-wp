/**
 * Modernization quiz slide-in and modal (spec 10), on articles and service
 * pages (inc/quiz-entries.php decides where).
 *
 * - The card appears after the visitor has scrolled 50% of the page or
 *   spent 30 seconds on it, whichever comes first. At most once per browser
 *   session (sessionStorage).
 * - Close: hidden, and not shown again for 7 days (localStorage). Answering
 *   counts the same way, so someone who took the quiz isn't asked again
 *   soon. Storage errors (private mode) are ignored.
 * - Answering question 1 opens the full quiz in a modal at question 2, with
 *   that answer kept (kpQuiz API in kp-quiz.js).
 * - Modal: focus moves in and is kept inside (Tab wraps), Esc / Close /
 *   backdrop close it, focus returns to what opened it, page scroll is
 *   locked while open.
 * - Reduced motion: the card appears without sliding (CSS).
 */
(function () {
	'use strict';

	var card = document.querySelector('[data-kp-quiz-slidein]');
	var modal = document.querySelector('[data-kp-quiz-modal]');
	if (!card || !modal || !window.kpQuiz) {
		return;
	}

	var DISMISS_KEY = 'kp_quiz_slidein_dismissed';
	var SESSION_KEY = 'kp_quiz_slidein_shown';
	var DISMISS_MS = 7 * 24 * 60 * 60 * 1000;
	var DELAY_MS = 30000;

	var dialog = modal.querySelector('[role="dialog"]');
	var quizRoot = modal.querySelector('[data-kp-quiz]');
	var quiz = window.kpQuiz.get(quizRoot);
	var opener = null;
	var timer = 0;

	function storageGet(store, key) {
		try {
			return window[store].getItem(key);
		} catch (e) {
			return null;
		}
	}

	function storageSet(store, key, value) {
		try {
			window[store].setItem(key, value);
		} catch (e) {
			// Private mode or storage full: the card may show again later.
		}
	}

	function dismissedRecently() {
		var at = parseInt(storageGet('localStorage', DISMISS_KEY), 10);
		return at > 0 && Date.now() - at < DISMISS_MS;
	}

	function remember() {
		storageSet('localStorage', DISMISS_KEY, String(Date.now()));
	}

	/* ---- Card ---- */

	function scrolledHalf() {
		var doc = document.documentElement;
		var range = doc.scrollHeight - window.innerHeight;
		return range > 0 && (window.scrollY || doc.scrollTop) / range >= 0.5;
	}

	function onScroll() {
		if (scrolledHalf()) {
			showCard();
		}
	}

	function stopWatching() {
		window.clearTimeout(timer);
		window.removeEventListener('scroll', onScroll);
	}

	function showCard() {
		stopWatching();
		if (!card.hidden) {
			return;
		}
		storageSet('sessionStorage', SESSION_KEY, '1');
		card.hidden = false;
		void card.offsetWidth; // Start the transition from the hidden state.
		card.classList.add('is-shown');
	}

	function hideCard() {
		card.classList.remove('is-shown');
		card.hidden = true;
	}

	card.querySelector('[data-kp-quiz-slidein-close]').addEventListener('click', function () {
		remember();
		hideCard();
	});

	Array.prototype.forEach.call(card.querySelectorAll('[data-answer]'), function (chip) {
		chip.addEventListener('click', function () {
			Array.prototype.forEach.call(card.querySelectorAll('[data-answer]'), function (c) {
				c.setAttribute('aria-pressed', c === chip ? 'true' : 'false');
			});
			remember();
			openModal(chip, parseInt(chip.getAttribute('data-answer'), 10));
		});
	});

	/* ---- Modal ---- */

	function focusables() {
		return Array.prototype.filter.call(
			dialog.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]):not([tabindex="-1"]), [tabindex]:not([tabindex="-1"])'),
			function (el) { return el.getClientRects().length > 0 && !el.closest('[hidden]') && !el.closest('[aria-hidden="true"]'); }
		);
	}

	function openModal(from, answer) {
		opener = from;

		// Lock page scroll without the page jumping sideways.
		var gap = window.innerWidth - document.documentElement.clientWidth;
		if (gap > 0) {
			document.body.style.paddingRight = gap + 'px';
		}
		document.documentElement.classList.add('kp-quiz-modal-open');

		modal.hidden = false;
		quiz.start({ entry: 'slidein', answers: [answer] });

		// The question heading (tabindex -1) takes focus.
		var heading = quizRoot.querySelector('[data-kp-quiz-text]');
		(heading || dialog).focus();
	}

	function closeModal() {
		if (modal.hidden) {
			return;
		}
		modal.hidden = true;
		document.documentElement.classList.remove('kp-quiz-modal-open');
		document.body.style.paddingRight = '';
		if (opener && document.contains(opener)) {
			opener.focus();
		}
		opener = null;
	}

	Array.prototype.forEach.call(modal.querySelectorAll('[data-kp-quiz-modal-close]'), function (el) {
		el.addEventListener('click', closeModal);
	});

	document.addEventListener('keydown', function (e) {
		if (modal.hidden) {
			return;
		}
		if (e.key === 'Escape' || e.key === 'Esc') {
			e.preventDefault();
			closeModal();
			return;
		}
		if (e.key !== 'Tab') {
			return;
		}
		var items = focusables();
		if (!items.length) {
			e.preventDefault();
			return;
		}
		var first = items[0];
		var last = items[items.length - 1];
		var active = document.activeElement;
		if (!dialog.contains(active)) {
			e.preventDefault();
			first.focus();
		} else if (e.shiftKey && active === first) {
			e.preventDefault();
			last.focus();
		} else if (!e.shiftKey && active === last) {
			e.preventDefault();
			first.focus();
		}
	});

	// Focus that escapes some other way (e.g. a click on the page behind in
	// some browsers) is pulled back in.
	document.addEventListener('focusin', function (e) {
		if (!modal.hidden && !dialog.contains(e.target)) {
			var items = focusables();
			(items[0] || dialog).focus();
		}
	});

	/* ---- Start ---- */

	if (dismissedRecently() || storageGet('sessionStorage', SESSION_KEY)) {
		return;
	}

	timer = window.setTimeout(showCard, DELAY_MS);
	window.addEventListener('scroll', onScroll, { passive: true });
	onScroll();
})();

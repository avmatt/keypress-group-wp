/**
 * Modernization quiz (spec 10). Plays every [data-kp-quiz] on the page
 * (template-parts/quiz.php) with the content in window.kpQuizConfig
 * (inc/quiz-config.php, printed by inc/quiz.php).
 *
 * Behaviour and timing follow reference/examples.html section 10:
 * - Intro → six questions → result. An answer is highlighted, then the next
 *   question slides in (260ms delay, 350ms slide). Back keeps the answers.
 * - Keys A–D answer while the question screen is on screen and focus isn't
 *   in a text field. On the hero card, before the first answer, only while
 *   focus is in the quiz.
 * - Result: 1.1s gauge with the score counting up, verdict, up to three risk
 *   flags, "Book a free review" (with need/system/quiz_score for the
 *   project form), "Email me this result", Start over.
 * - Reduced motion: no slides; gauge and score jump to their final value.
 * - An aria-live region announces each question and the result. When the
 *   focused element disappears (an answer, Start), focus moves to the new
 *   screen's heading.
 *
 * dataLayer (only when it exists):
 *   kp_quiz_start { entry }, kp_quiz_answer { q: 1..6 },
 *   kp_quiz_complete { score: 0..12, verdict: good|aging|modernize },
 *   kp_quiz_book_click, generate_lead { form: 'quiz' } (email sent).
 *
 * Hero card: after the last answer the result opens on the quiz page
 * (C.resultUrl?from=hero&a=<answers>&new=1), where there is room for it.
 * That page shows the result straight away; kp_quiz_complete and the
 * completion count happen there, once (`new` is then removed from the URL,
 * so a reload or a shared link shows the result without counting again).
 *
 * API for other entry points (the slide-in, spec 10 part 2):
 *   window.kpQuiz.get(root).start({ entry: 'slidein', answers: [2] })
 *   starts at the first unanswered question with those answers kept.
 */
(function () {
	'use strict';

	var C = window.kpQuizConfig;
	if (!C || !document.querySelector || !window.fetch) {
		return;
	}

	var RM = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var ENTRIES = ['page', 'hero', 'article', 'slidein', 'lp'];
	var N = C.questions.length;

	function push(data) {
		if (window.dataLayer && typeof window.dataLayer.push === 'function') {
			window.dataLayer.push(data);
		}
	}

	function attribution() {
		if (typeof window.kpAttribution === 'function') {
			return window.kpAttribution() || {};
		}
		return {};
	}

	/* Nonce + start token, shared by every quiz on the page. */
	var tokenRequest = null;
	function token(fresh) {
		if (fresh) {
			tokenRequest = null;
		}
		if (!tokenRequest) {
			tokenRequest = window.fetch(C.tokenUrl, { credentials: 'same-origin', cache: 'no-store' })
				.then(function (r) {
					if (!r.ok) {
						throw new Error('token ' + r.status);
					}
					return r.json();
				})
				.catch(function (err) {
					tokenRequest = null;
					throw err;
				});
		}
		return tokenRequest;
	}

	/* Scoring: the same rules as kp_quiz_score() in inc/quiz.php. */
	function score(answers) {
		var total = 0;
		var max = 0;
		var flagged = [];
		var system = '';

		C.questions.forEach(function (q, i) {
			var pts = q.answers.map(function (a) { return a.points; });
			max += Math.max.apply(null, pts);
			var a = q.answers[answers[i]];
			total += a.points;
			if (a.points > 0) {
				flagged.push({ key: q.key, points: a.points, order: i });
			}
			if (a.system) {
				system = a.system;
			}
		});

		flagged.sort(function (a, b) { return (b.points - a.points) || (a.order - b.order); });

		var result = C.results[C.results.length - 1];
		for (var r = 0; r < C.results.length; r++) {
			if (total <= C.results[r].max) {
				result = C.results[r];
				break;
			}
		}

		return {
			score: total,
			max: max,
			pct: max ? Math.round(total / max * 100) : 0,
			result: result,
			flags: flagged.slice(0, 3),
			system: system
		};
	}

	function bookingUrl(s) {
		try {
			var u = new URL(C.bookingUrl, window.location.href);
			u.searchParams.set('need', 'modernize');
			if (s.system) {
				u.searchParams.set('system', s.system);
			}
			u.searchParams.set('quiz_score', String(s.score));
			return u.toString();
		} catch (e) {
			return C.bookingUrl;
		}
	}

	function format(str, a, b) {
		return str.replace('%1$d', a).replace('%2$d', b).replace('%d', a);
	}

	function isTextField(el) {
		return !!el && (/^(INPUT|TEXTAREA|SELECT)$/.test(el.tagName) || el.isContentEditable);
	}

	function Quiz(root) {
		var $ = function (sel) { return root.querySelector(sel); };
		var screens = {
			intro: $('[data-kp-quiz-screen="intro"]'),
			q: $('[data-kp-quiz-screen="q"]'),
			r: $('[data-kp-quiz-screen="r"]')
		};
		var live = $('[data-kp-quiz-live]');
		var countEl = $('[data-kp-quiz-count]');
		var textEl = $('[data-kp-quiz-text]');
		var optsEl = $('[data-kp-quiz-opts]');
		var backBtn = $('[data-kp-quiz-back]');
		var bars = root.querySelectorAll('.kp-quiz__prog i');
		var arc = $('[data-kp-quiz-arc]');
		var scoreEl = $('[data-kp-quiz-score]');
		var scoreText = $('[data-kp-quiz-score-text]');
		var verdictEl = $('[data-kp-quiz-verdict]');
		var summaryEl = $('[data-kp-quiz-summary]');
		var flagsEl = $('[data-kp-quiz-flags]');
		var bookLink = $('[data-kp-quiz-book]');
		var mail = $('[data-kp-quiz-mail]');
		var email = mail.querySelector('input[type="email"]');
		var sendBtn = mail.querySelector('button[type="submit"]');
		var msg = $('[data-kp-quiz-msg]');

		var i = 0;
		var answers = [];
		var locked = false;
		var view = 'intro';
		var entry = root.getAttribute('data-entry') || 'page';
		// Hero card (UI refresh A): open on the first question. The quiz only
		// counts as started (kp_quiz_start, start token) once the visitor
		// answers it. Letter shortcuts work from the first question, but
		// until then only when focus is in the quiz or on nothing else.
		var instant = root.hasAttribute('data-kp-quiz-instant');
		var begun = false;
		var countTimer = 0;
		var advanceTimer = 0;

		// The quiz page knows which link brought the visitor (?from=hero).
		if (entry === 'page') {
			try {
				var from = new URLSearchParams(window.location.search).get('from');
				if (from && ENTRIES.indexOf(from) > -1) {
					entry = from;
				}
			} catch (e) { /* old browser: keep 'page' */ }
		}

		/**
		 * Run fn, which replaces or hides what has focus; then, if focus was in
		 * the quiz and got lost, move it to target.
		 */
		function keepFocus(fn, target) {
			var before = document.activeElement;
			var inside = before && root.contains(before);
			fn();
			if (inside && (!root.contains(before) || before.closest('[hidden]') || before.disabled)) {
				target.focus();
			}
		}

		function show(name) {
			view = name;
			Object.keys(screens).forEach(function (k) {
				screens[k].hidden = k !== name;
			});
		}

		function slideIn(el) {
			el.classList.remove('is-in');
			if (!RM) {
				void el.offsetWidth; // Restart the animation.
				el.classList.add('is-in');
			}
		}

		function announce(text) {
			live.textContent = '';
			// A new text node after a tick, so the same text is read again.
			window.setTimeout(function () { live.textContent = text; }, 50);
		}

		/**
		 * @param {boolean} [quiet] Render without the slide-in animation or a
		 *                          screen reader announcement (instant mode,
		 *                          before the visitor has done anything).
		 */
		function ask(quiet) {
			var q = C.questions[i];
			var position = format(C.text.count, i + 1, N);

			keepFocus(function () {
				show('q');
				countEl.textContent = position;
				textEl.textContent = q.text;
				backBtn.disabled = i === 0;
				Array.prototype.forEach.call(bars, function (b, k) {
					b.classList.toggle('is-on', k <= i);
				});

				optsEl.textContent = '';
				q.answers.forEach(function (a, k) {
					var key = String.fromCharCode(65 + k);
					var b = document.createElement('button');
					b.type = 'button';
					b.className = 'kp-quiz__opt';
					b.setAttribute('aria-pressed', answers[i] === k ? 'true' : 'false');
					b.setAttribute('aria-keyshortcuts', key);
					var label = document.createElement('span');
					label.textContent = a.label;
					var kbd = document.createElement('kbd');
					kbd.setAttribute('aria-hidden', 'true');
					kbd.textContent = key;
					b.appendChild(label);
					b.appendChild(kbd);
					b.addEventListener('click', function () { choose(k, b); });
					optsEl.appendChild(b);
				});
			}, textEl);

			if (!quiet) {
				slideIn(screens.q);
				announce(position + ': ' + q.text);
			}
		}

		// Instant mode: show the first question, nothing started yet.
		function prime() {
			i = 0;
			answers = [];
			locked = false;
			begun = false;
			root.classList.remove('is-begun');
			ask(true);
		}

		function choose(k, b) {
			if (locked) {
				return;
			}
			locked = true;
			if (instant && !begun) {
				begun = true;
				root.classList.add('is-begun');
				push({ event: 'kp_quiz_start', entry: entry });
				token().catch(function () { /* Retried when sending. */ });
			}
			answers[i] = k;
			Array.prototype.forEach.call(optsEl.children, function (x) {
				x.setAttribute('aria-pressed', x === b ? 'true' : 'false');
			});
			push({ event: 'kp_quiz_answer', q: i + 1 });

			advanceTimer = window.setTimeout(function () {
				locked = false;
				if (i < N - 1) {
					i++;
					ask();
				} else {
					result();
				}
			}, RM ? 0 : 260);
		}

		/* Hero card: the result opens on the quiz page. */
		function openResultPage() {
			var url;
			try {
				url = new URL(C.resultUrl, window.location.href);
			} catch (e) {
				return false;
			}
			if (url.pathname === window.location.pathname) {
				return false;
			}
			url.searchParams.set('from', entry);
			url.searchParams.set('a', answers.join(''));
			url.searchParams.set('new', '1');
			locked = true;
			root.classList.add('is-leaving');
			window.location.assign(url.toString());
			return true;
		}

		/**
		 * @param {boolean} [quiet] Don't report the completion (a reload or a
		 *   shared result link).
		 */
		function result(quiet) {
			if (instant && C.resultUrl && openResultPage()) {
				return;
			}
			var s = score(answers);
			var color = s.result.color;

			keepFocus(function () {
				show('r');
				root.style.setProperty('--kp-quiz-color', color);
				verdictEl.textContent = s.result.verdict;
				summaryEl.textContent = s.result.summary;
				scoreText.textContent = format(C.text.score_label, s.pct);

				flagsEl.textContent = '';
				var rows = s.flags.length ? s.flags.map(function (f) {
					var copy = C.flags[f.key] || { label: f.key, text: '' };
					return { label: copy.label, text: copy.text, high: f.points === 2 };
				}) : [{ label: C.allClear.label, text: C.allClear.text, high: false }];
				rows.forEach(function (row) {
					var li = document.createElement('li');
					li.className = 'kp-quiz__flag' + (row.high ? ' is-high' : '');
					var tag = document.createElement('span');
					tag.className = 'kp-quiz__tag';
					tag.textContent = row.label;
					var txt = document.createElement('span');
					txt.textContent = row.text;
					li.appendChild(tag);
					li.appendChild(txt);
					flagsEl.appendChild(li);
				});

				bookLink.href = bookingUrl(s);
				resetMail();
			}, verdictEl);

			slideIn(screens.r);
			gauge(s.pct);
			announce(C.text.result_label + ': ' + s.result.verdict + '. ' + format(C.text.score_label, s.pct) + '.');

			if (quiet !== true) {
				push({ event: 'kp_quiz_complete', score: s.score, verdict: s.result.key });
				countCompletion();
			}
		}

		/**
		 * Show the result for a full set of answers (the quiz page, opened
		 * from the hero card).
		 *
		 * @param {number[]} list One answer index per question.
		 * @param {boolean} quiet Don't report the completion.
		 */
		function showResult(list, quiet) {
			reset();
			begun = true;
			root.classList.add('is-begun');
			answers = list.slice();
			i = N - 1;
			result(quiet);
		}

		/* Gauge: from 0 to pct over 1.1s (CSS transition), score counts up. */
		function gauge(pct) {
			window.cancelAnimationFrame(countTimer);
			arc.classList.add('is-instant');
			arc.style.strokeDashoffset = '100';
			void arc.getBoundingClientRect();
			if (!RM) {
				arc.classList.remove('is-instant');
			}

			if (RM) {
				arc.style.strokeDashoffset = String(100 - pct);
				scoreEl.textContent = String(pct);
				return;
			}

			window.requestAnimationFrame(function () {
				arc.style.strokeDashoffset = String(100 - pct);
			});
			var t0 = window.performance.now();
			(function tick(t) {
				var p = Math.min(1, Math.max(0, (t - t0) / 1100));
				scoreEl.textContent = String(Math.round(pct * (1 - Math.pow(1 - p, 3))));
				if (p < 1) {
					countTimer = window.requestAnimationFrame(tick);
				}
			})(t0);
		}

		/* Anonymous completion count (no personal data). */
		function countCompletion() {
			var done = answers.slice();
			token().then(function (t) {
				var body = new URLSearchParams();
				body.set('action', 'kp_quiz_complete');
				body.set('_kpnonce', t.nonce);
				body.set('answers', done.join(','));
				return window.fetch(C.completeUrl, { method: 'POST', credentials: 'same-origin', body: body });
			}).catch(function () { /* Reporting only: never bother the visitor. */ });
		}

		function setMsg(text, kind) {
			msg.textContent = text;
			msg.className = 'kp-quiz__msg' + (kind ? ' is-' + kind : '');
		}

		function resetMail() {
			mail.hidden = false;
			email.value = '';
			email.removeAttribute('aria-invalid');
			sendBtn.disabled = false;
			setMsg('', '');
		}

		/**
		 * @param {boolean} retried Second try after an expired nonce.
		 * @param {string} [started] Start token from the first try. A retry
		 *   keeps it: a fresh one is seconds old and fails the server's
		 *   minimum-time check, which silently drops the request as a bot.
		 */
		function send(retried, started) {
			var usedStarted = started;
			return token(retried).then(function (t) {
				var body = new FormData(mail);
				var attr = attribution();
				usedStarted = started || t.started;
				body.set('action', 'kp_quiz');
				body.set('_kpnonce', t.nonce);
				body.set('kp_started', usedStarted);
				body.set('answers', answers.join(','));
				body.set('entry', entry);
				body.set('page_url', window.location.origin + window.location.pathname);
				Object.keys(attr).forEach(function (key) {
					if (typeof attr[key] === 'string') {
						body.set(key, attr[key]);
					}
				});
				return window.fetch(C.postUrl, { method: 'POST', credentials: 'same-origin', body: body });
			}).then(function (r) {
				return r.json().catch(function () { return { ok: false }; }).then(function (data) {
					if (!retried && data && data.code === 'expired') {
						return send(true, usedStarted);
					}
					return data;
				});
			});
		}

		mail.addEventListener('submit', function (e) {
			e.preventDefault();
			var value = email.value.trim();
			if (!/^\S+@\S+\.\S+$/.test(value)) {
				email.setAttribute('aria-invalid', 'true');
				setMsg(C.text.email_invalid, 'error');
				email.focus();
				return;
			}
			email.removeAttribute('aria-invalid');
			sendBtn.disabled = true;
			setMsg('', '');

			send(false).then(function (data) {
				sendBtn.disabled = false;
				if (data && data.ok) {
					push({ event: 'generate_lead', form: 'quiz' });
					keepFocus(function () { mail.hidden = true; }, msg);
					setMsg(data.message || C.text.email_sent, 'ok');
					return;
				}
				if (data && data.code === 'invalid' && data.message === C.text.email_invalid) {
					email.setAttribute('aria-invalid', 'true');
				}
				setMsg((data && data.message) || C.text.email_error, 'error');
			}).catch(function () {
				sendBtn.disabled = false;
				setMsg(C.text.email_error, 'error');
			});
		});

		bookLink.addEventListener('click', function () {
			push({ event: 'kp_quiz_book_click' });
		});

		backBtn.addEventListener('click', function () {
			if (i > 0 && !locked) {
				i--;
				ask();
			}
		});

		$('[data-kp-quiz-restart]').addEventListener('click', function () {
			reset();
			// Instant mode: reset() already moved focus to the first question.
			if (!instant) {
				$('[data-kp-quiz-start]').focus();
			}
		});

		$('[data-kp-quiz-start]').addEventListener('click', function () {
			start({});
		});

		document.addEventListener('keydown', function (e) {
			if (view !== 'q' || locked || e.metaKey || e.ctrlKey || e.altKey || e.key.length !== 1 || isTextField(e.target)) {
				return;
			}
			// Not started yet (hero card): only once the visitor is in the quiz
			// (focus inside it). A stray key elsewhere isn't an answer.
			if (instant && !begun && !root.contains(document.activeElement)) {
				return;
			}
			// With the quiz modal open, only the quiz inside it answers.
			var modal = document.querySelector('.kp-quiz-modal:not([hidden])');
			if (modal && !modal.contains(root)) {
				return;
			}
			var rect = root.getBoundingClientRect();
			if (rect.bottom < 0 || rect.top > window.innerHeight || (!rect.width && !rect.height)) {
				return;
			}
			var k = e.key.toUpperCase().charCodeAt(0) - 65;
			var b = optsEl.children[k];
			if (k >= 0 && b) {
				e.preventDefault();
				b.click();
			}
		});

		function reset() {
			window.cancelAnimationFrame(countTimer);
			// A pending "next question" from before a restart must not run.
			window.clearTimeout(advanceTimer);
			i = 0;
			answers = [];
			locked = false;
			resetMail();
			if (instant) {
				prime();
			} else {
				show('intro');
			}
		}

		/**
		 * @param {{entry?: string, answers?: number[]}} opts
		 */
		function start(opts) {
			reset();
			begun = true;
			root.classList.add('is-begun');
			if (opts.entry && ENTRIES.indexOf(opts.entry) > -1) {
				entry = opts.entry;
			}
			push({ event: 'kp_quiz_start', entry: entry });

			(opts.answers || []).forEach(function (k, q) {
				if (q < N - 1 && C.questions[q].answers[k]) {
					answers[q] = k;
					push({ event: 'kp_quiz_answer', q: q + 1 });
				}
			});
			i = answers.length;
			ask();
			token().catch(function () { /* Retried when sending. */ });
		}

		if (instant) {
			prime();
		}

		// The quiz page, opened with answers (?a=…): straight to the result.
		if (root.getAttribute('data-entry') === 'page') {
			try {
				var params = new URLSearchParams(window.location.search);
				var raw = params.get('a') || '';
				var list = raw.split('').map(function (d) { return parseInt(d, 10); });
				var valid = raw.length === N && list.every(function (k, q) {
					return k >= 0 && k < C.questions[q].answers.length;
				});
				if (valid) {
					var isNew = params.get('new') === '1';
					showResult(list, !isNew);
					if (isNew && window.history && window.history.replaceState) {
						params.delete('new');
						var qs = params.toString();
						window.history.replaceState(null, '', window.location.pathname + (qs ? '?' + qs : '') + window.location.hash);
					}
				}
			} catch (e) { /* old browser: the quiz starts from the intro */ }
		}

		return { start: start, reset: reset, root: root };
	}

	var instances = [];

	function mount(root) {
		if (!root.kpQuiz) {
			root.kpQuiz = new Quiz(root);
			instances.push(root.kpQuiz);
		}
		return root.kpQuiz;
	}

	Array.prototype.forEach.call(document.querySelectorAll('[data-kp-quiz]'), mount);

	window.kpQuiz = {
		mount: mount,
		get: function (root) { return root && (root.kpQuiz || mount(root)); }
	};
})();

/**
 * Spec 01: animated logo.
 *
 * Ported from reference/logo-animation.js: geometry, easing and timing are
 * unchanged. The SVG (template-parts/logo.php) is server-rendered in its final
 * state, which is exactly render(DUR). The animation plays once per browser
 * session, on the first page viewed, 250ms after DOMContentLoaded, and never
 * with prefers-reduced-motion. window.kpLogo.play() replays it (testing only).
 */
(function () {
	'use strict';

	// Remove the early guard set by the inline script in template-parts/logo.php.
	var unhide = function () { document.documentElement.classList.remove('kp-logo-pending'); };

	var $ = function (id) { return document.getElementById('kp-logo-' + id); };
	var logo = document.getElementById('kp-logo');
	var icon = $('icon'), enter = $('enter'), flap = $('flap'), shadow = $('shadow'), reveal = $('reveal-path'), upper = $('upper');
	var sweep = $('sweep-rect');

	if (!logo || !icon || !enter || !flap || !shadow || !reveal || !upper || !sweep || !window.requestAnimationFrame) {
		unhide();
		return;
	}

	var STORAGE_KEY = 'kp-logo-played';
	var START_DX = 612; // icon starts just past the right end of the tagline
	var DUR = 2.05;
	var DELAY = 250;

	var clamp = function (v, a, b) { a = a === undefined ? 0 : a; b = b === undefined ? 1 : b; return Math.min(b, Math.max(a, v)); };
	var seg = function (t, a, b) { return clamp((t - a) / (b - a)); };
	var easeOut = function (p) { return 1 - Math.pow(1 - p, 3); };
	var easeInOut = function (p) { return p < 0.5 ? 4 * p * p * p : 1 - Math.pow(-2 * p + 2, 3) / 2; };
	// slide ease: cubic-bezier(.45,0,.2,1) style; monotonic, so the icon never stalls or backs up
	var glide = function (p) {
		var lo = 0, hi = 1, x1 = 0.45, x2 = 0.2, y1 = 0, y2 = 1, u = p;
		for (var i = 0; i < 24; i++) {
			u = (lo + hi) / 2;
			var x = 3 * (1 - u) * (1 - u) * u * x1 + 3 * (1 - u) * u * u * x2 + u * u * u;
			if (x < p) { lo = u; } else { hi = u; }
		}
		return 3 * (1 - u) * (1 - u) * u * y1 + 3 * (1 - u) * u * u * y2 + u * u * u;
	};
	var mix = function (a, b, p) { return a + (b - a) * p; };
	var f = function (v) { return v.toFixed(2); };
	var shade = function (hex, k) { // k<0 darkens
		var n = parseInt(hex.slice(1), 16), r = n >> 16, g = n >> 8 & 255, b = n & 255;
		var c = function (v) { return Math.round(k < 0 ? v * (1 + k) : v + (255 - v) * k); };
		return 'rgb(' + c(r) + ',' + c(g) + ',' + c(b) + ')';
	};
	var K = 0.72, CY = 67.3;

	// shared geometry; r = how far the fold-made corners have rounded (0 flat, 1 landed)
	function shapes(r) {
		var a = 7.3 * r, b = 7.7 * r, c = 10 * r, g = 3 * r, h = 3.5 * r;
		var ud = 'M25,' + f(34 + h) + ' Q25,34 ' + f(25 + K * g) + ',' + f(34 - g) + ' L35.44,19.5 Q38.7,15 43.5,15 L62.7,15 L' + f(25 + K * c) + ',' + f(CY - c) + ' L25,' + f(CY - c) + ' Z';
		upper.setAttribute('d', ud);
		shadow.setAttribute('d', ud);
		var flapOps = [['M', [25, 34]], ['L', [63.2, 87]], ['L', [45, 87]], ['Q', [39.2, 87], [35.6, 82]], ['L', [25 + K * b, CY + b]], ['Q', [25, CY], [25, CY - a]]];
		return { a: a, b: b, g: g, h: h, flapOps: flapOps };
	}
	function opsToD(ops, map) {
		return ops.map(function (op) {
			return op[0] + op.slice(1).map(function (p) { return map(p).map(f).join(','); }).join(' ');
		}).join(' ') + ' Z';
	}
	function revealAt(dx, s) {
		var X = function (x, y) { return f(x + dx) + ',' + f(y); };
		reveal.setAttribute('d', 'M' + X(43.5, -10) + ' L' + X(43.5, 15) + ' Q' + X(38.7, 15) + ' ' + X(35.44, 19.5) + ' L' + X(25 + K * s.g, 34 - s.g) + ' Q' + X(25, 34) + ' ' + X(25, 34 + s.h) + ' L' + X(25, CY - s.a) + ' Q' + X(25, CY) + ' ' + X(25 + K * s.b, CY + s.b) + ' L' + X(25 + K * (110 - CY), 110) + ' L' + X(2000, 110) + ' L' + X(2000, -10) + ' Z');
	}
	function seamStroke(on, fc) {
		if (on) {
			[flap, upper].forEach(function (el) { el.setAttribute('stroke', fc); el.setAttribute('stroke-width', '.8'); el.setAttribute('stroke-linejoin', 'round'); });
		} else {
			// The reference removes only 'stroke'; drop the rest too, so the end state matches the server markup exactly.
			[flap, upper].forEach(function (el) { el.removeAttribute('stroke'); el.removeAttribute('stroke-width'); el.removeAttribute('stroke-linejoin'); });
		}
	}

	// flat strip runs from the top end (50.7,15) to the mirrored bottom end (-4.1,87)
	var SC = [23.3, 51], SA = Math.atan2(15 - 87, 50.7 + 4.1) * 180 / Math.PI;
	var D = 220; // viewing distance for the fold's perspective

	function render(t) {
		// 1. unroll from the centre along the strip's own axis
		var pe = easeOut(seg(t, 0, 0.8));
		enter.setAttribute('transform', 'translate(' + SC[0] + ' ' + SC[1] + ') rotate(' + f(SA) + ') scale(' + (0.02 + 0.98 * pe).toFixed(4) + ' 1) rotate(' + f(-SA) + ') translate(' + (-SC[0]) + ' ' + (-SC[1]) + ')');
		enter.style.opacity = seg(t, 0, 0.12);

		// 2. fold with perspective: the lower arm swings toward the viewer about x=25
		var pf = easeInOut(seg(t, 0, 0.8));
		var phi = Math.PI * (1 - pf), cs = Math.cos(phi), sn = Math.sin(phi);
		var sh = shapes(pf);
		var proj = function (pt) { var u = pt[0] - 25, k = D / (D - u * sn); return [25 + u * cs * k, 51 + (pt[1] - 51) * k]; };
		flap.removeAttribute('transform');
		flap.setAttribute('d', opsToD(sh.flapOps, proj));
		var fc = shade('#4d93d8', -0.2 * sn);
		flap.setAttribute('fill', fc);
		seamStroke(cs < -0.9, fc);
		// shade sweeps across the upper arm, trailing the flap's outer edge
		var edge = cs > 0 ? 38.2 * cs * (D / (D - 38.2 * sn)) : 0;
		sweep.setAttribute('width', f(Math.max(0, edge)));
		shadow.setAttribute('clip-path', 'url(#kp-logo-sweep)');
		shadow.setAttribute('opacity', cs > 0 ? 1 : 0);

		// 3. slide left; the wordmark and tagline are uncovered from behind the chevron's leading edge
		var dx = mix(START_DX, 0, glide(seg(t, 0.75, 1.87)));
		icon.setAttribute('transform', 'translate(' + f(dx) + ' 0)');
		revealAt(dx, sh);
	}

	var t = 0, playing = false, last = 0;
	function frame(now) {
		if (!playing) { return; }
		var dt = Math.min(0.05, (now - last) / 1000);
		last = now;
		t = Math.min(DUR, t + dt);
		render(t);
		if (t < DUR) {
			window.requestAnimationFrame(frame);
		} else {
			playing = false;
		}
	}
	function play() {
		t = 0;
		last = window.performance.now();
		render(0);
		unhide();
		if (!playing) {
			playing = true;
			window.requestAnimationFrame(frame);
		}
	}

	window.kpLogo = { play: play };

	var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	if (reduce) {
		unhide();
		return;
	}

	// Once per session. If storage is unavailable, don't play (it would replay on every page).
	try {
		if (window.sessionStorage.getItem(STORAGE_KEY)) {
			unhide();
			return;
		}
		window.sessionStorage.setItem(STORAGE_KEY, '1');
	} catch (e) {
		unhide();
		return;
	}

	function start() {
		// Play only while the inline guard still hides the logo. If its fail-safe has
		// already shown the finished logo (slow page, script delayed by an optimizer)
		// or the guard never ran, keep the static logo: blanking it now would flash.
		// The session flag is already set, so later pages stay static too.
		if (!document.documentElement.classList.contains('kp-logo-pending')) {
			return;
		}
		render(0); // reset as early as possible: frame 0 is blank, then the strip unrolls
		unhide();
		window.setTimeout(play, DELAY);
	}
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();

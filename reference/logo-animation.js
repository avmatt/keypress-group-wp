// Reference animation from the concept page. Port into the theme; see specs/01-animated-logo.md
/* Animated logo */
(() => {
  const START_DX = 612;            // icon starts just past the right end of the tagline
  const $ = id => document.getElementById(id);
  const icon = $('icon'), enter = $('enter'), flap = $('flap'), shadow = $('shadow'), reveal = $('revealPath'), upper = $('upper');
  const tag = $('tag'), sweep = $('sweepRect');
  const scrub = $('scrubber'), timeEl = $('time');

  const clamp = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v));
  const seg = (t, a, b) => clamp((t - a) / (b - a));
  const easeOut = p => 1 - Math.pow(1 - p, 3);
  const easeInOut = p => p < .5 ? 4 * p * p * p : 1 - Math.pow(-2 * p + 2, 3) / 2;
  // slide ease: cubic-bezier(.45,0,.2,1) style; monotonic, so the icon never stalls or backs up
  const glide = p => { let lo = 0, hi = 1, x1 = .45, x2 = .2, y1 = 0, y2 = 1, u = p;
    for (let i = 0; i < 24; i++) { u = (lo + hi) / 2; const x = 3*(1-u)*(1-u)*u*x1 + 3*(1-u)*u*u*x2 + u*u*u; if (x < p) lo = u; else hi = u; }
    return 3*(1-u)*(1-u)*u*y1 + 3*(1-u)*u*u*y2 + u*u*u; };
  const mix = (a, b, p) => a + (b - a) * p;
  const f = v => v.toFixed(2);
  const shade = (hex, k) => { // k<0 darkens
    const n = parseInt(hex.slice(1), 16); let r = n >> 16, g = n >> 8 & 255, b = n & 255;
    const c = v => Math.round(k < 0 ? v * (1 + k) : v + (255 - v) * k);
    return `rgb(${c(r)},${c(g)},${c(b)})`;
  };
  const K = .72, CY = 67.3;

  // shared geometry; r = how far the fold-made corners have rounded (0 flat, 1 landed)
  function shapes(r) {
    const a = 7.3 * r, b = 7.7 * r, c = 10 * r, g = 3 * r, h = 3.5 * r;
    const ud = `M25,${f(34 + h)} Q25,34 ${f(25 + K * g)},${f(34 - g)} L35.44,19.5 Q38.7,15 43.5,15 L62.7,15 L${f(25 + K * c)},${f(CY - c)} L25,${f(CY - c)} Z`;
    upper.setAttribute('d', ud); shadow.setAttribute('d', ud);
    const flapOps = [['M', [25, 34]], ['L', [63.2, 87]], ['L', [45, 87]], ['Q', [39.2, 87], [35.6, 82]], ['L', [25 + K * b, CY + b]], ['Q', [25, CY], [25, CY - a]]];
    return { a, b, g, h, flapOps };
  }
  const opsToD = (ops, map) => ops.map(([cmd, ...pts]) => cmd + pts.map(p => map(p).map(f).join(',')).join(' ')).join(' ') + ' Z';
  function revealAt(dx, s) {
    const X = (x, y) => `${f(x + dx)},${f(y)}`;
    reveal.setAttribute('d', `M${X(43.5, -10)} L${X(43.5, 15)} Q${X(38.7, 15)} ${X(35.44, 19.5)} L${X(25 + K * s.g, 34 - s.g)} Q${X(25, 34)} ${X(25, 34 + s.h)} L${X(25, CY - s.a)} Q${X(25, CY)} ${X(25 + K * s.b, CY + s.b)} L${X(25 + K * (110 - CY), 110)} L${X(2000, 110)} L${X(2000, -10)} Z`);
  }
  function seamStroke(on, fc) {
    if (on) [flap, upper].forEach(el => { el.setAttribute('stroke', fc); el.setAttribute('stroke-width', '.8'); el.setAttribute('stroke-linejoin', 'round'); });
    else { flap.removeAttribute('stroke'); upper.removeAttribute('stroke'); }
  }

  /* ---------- Refined ---------- */
  const B = { dur: 2.05, beats: [[0, .8], [0, .8], [.75, 1.87]], ids: 'B' };
  // flat strip runs from the top end (50.7,15) to the mirrored bottom end (-4.1,87)
  const SC = [23.3, 51], SA = Math.atan2(15 - 87, 50.7 + 4.1) * 180 / Math.PI;
  const D = 220;                 // viewing distance for the fold's perspective
  B.render = t => {
    // 1. unroll from the centre along the strip's own axis
    const pe = easeOut(seg(t, 0, .8));
    enter.setAttribute('transform', `translate(${SC[0]} ${SC[1]}) rotate(${f(SA)}) scale(${(0.02 + 0.98 * pe).toFixed(4)} 1) rotate(${f(-SA)}) translate(${-SC[0]} ${-SC[1]})`);
    enter.style.opacity = seg(t, 0, .12);

    // 2. fold with perspective: the lower arm swings toward the viewer about x=25
    const pf = easeInOut(seg(t, 0, .8));
    const phi = Math.PI * (1 - pf), cs = Math.cos(phi), sn = Math.sin(phi);
    const sh = shapes(pf);
    const proj = ([x, y]) => { const u = x - 25, k = D / (D - u * sn); return [25 + u * cs * k, 51 + (y - 51) * k]; };
    flap.removeAttribute('transform');
    flap.setAttribute('d', opsToD(sh.flapOps, proj));
    const fc = shade('#4d93d8', -0.2 * sn);
    flap.setAttribute('fill', fc); seamStroke(cs < -.9, fc);
    // shade sweeps across the upper arm, trailing the flap's outer edge
    const edge = cs > 0 ? 38.2 * cs * (D / (D - 38.2 * sn)) : 0;
    sweep.setAttribute('width', f(Math.max(0, edge)));
    shadow.setAttribute('clip-path', 'url(#sweep)');
    shadow.setAttribute('opacity', cs > 0 ? 1 : 0);

    // 3. slide left; the wordmark and tagline are uncovered from behind the chevron's leading edge
    const dx = mix(START_DX, 0, glide(seg(t, .75, 1.87)));
    icon.setAttribute('transform', `translate(${f(dx)} 0)`);
    revealAt(dx, sh);
  };

  let t = 0, playing = false, last = 0;
  function frame(now){
    if(!playing) return;
    const dt = Math.min(.05, (now - last) / 1000); last = now;
    t = Math.min(B.dur, t + dt); B.render(t);
    if(t < B.dur) requestAnimationFrame(frame); else playing = false;
  }
  function play(){ t = 0; playing = true; last = performance.now(); B.render(0); requestAnimationFrame(frame); }
  const reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  B.render(B.dur);
  $('logoReplay').addEventListener('click', play);
  if(!reduce){
    let started = false;
    new IntersectionObserver(es => { if(es[0].isIntersecting && !started){ started = true; setTimeout(play, 250); } }, {threshold:.5}).observe($('logo'));
  }
})();

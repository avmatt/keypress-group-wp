# Spec 01: Animated logo

## Goal
Give the brand a memorable first impression. The Keypress mark animates once when a visitor first arrives, then settles into the normal logo.

## Reference
- `reference/examples.html` → section 01 (click Replay to watch it)
- `reference/logo.svg.html`: the logo as inline SVG (`#icon`, `#enter`, `#upper`, `#shadow`, `#flap`, `#word`, `#tag`, clip paths `#reveal` and `#sweep`)
- `reference/logo-animation.js`: the approved animation code, including `B.render(t)`. Duration is **2.05s**.

## Behavior
1. **0–0.8s:** the forward-slash strip unrolls from its center **and** folds into the chevron at the same time. The lower arm swings toward the viewer with a perspective fold and its shade sweeps across the upper arm.
2. **0.75–1.87s:** the chevron slides left from the end of the tagline to its resting place, uncovering the wordmark and tagline behind its leading edge.
3. It ends exactly on the static logo.

## When it plays
- Once per browser session, on the first page viewed (any page). Store a flag in `sessionStorage` (wrapped in try/catch). Every later page view shows the static logo straight away.
- Start about 250ms after `DOMContentLoaded`.
- Never with `prefers-reduced-motion: reduce`.
- Without JS, the logo shows in its final static state.

## Requirements
- Replace the current header logo `<img>` (`logo-keypress-*.png`) with the inline SVG, wrapped in the existing home link. Put it in a template part, e.g. `template-parts/logo.php`.
- Keep an accessible name: `role="img"` + `aria-label="Keypress Software Development Group"` on the SVG, or a visually hidden text label in the link.
- Server-render the SVG in its **final** state. The script resets it to frame 0 only when it is about to play, so there is never a flash of a half-drawn logo and nothing shifts when it starts.
- **No layout shift:** the SVG's box is the size of the final logo. During the slide the icon starts off to the right, so use `overflow: visible` on the SVG and make sure nothing in the header reflows (the reveal clip path hides the wordmark; it doesn't collapse).
- Fit the header height the theme uses today. Wordmark color `#002649`, tagline black, chevron blue `#4d93d8` with the gradient from the reference.
- Port the reference JS into `assets/js/kp-logo.js`. Keep the geometry and timing; remove the demo-only parts (Replay button, IntersectionObserver trigger, `window.__render`).
- Expose `window.kpLogo.play()` for testing only.
- If the floating header (spec 04) shrinks the logo, scale the SVG with CSS; don't re-run the animation.
- Footer logo stays a static image (or a static copy of the SVG). No animation there.

## Acceptance criteria
- [ ] New session, first page: animation plays once, in ~2s, and ends on a pixel-identical static logo.
- [ ] Navigate to a second page: no animation.
- [ ] Reduced motion on: static logo, no animation.
- [ ] JS disabled: static logo.
- [ ] Lighthouse CLS on the home page is unchanged or better than the baseline.
- [ ] Logo link still goes home; screen readers announce the company name.
- [ ] Looks sharp on retina at desktop and mobile header sizes.

## Out of scope
Animating the footer logo, or animation on hover.

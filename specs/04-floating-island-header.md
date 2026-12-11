# Spec 04: Floating island header

## Goal
Keep navigation and the main call to action in reach on every screen without taking up space. At the top of the page the header is a full-width bar; once the visitor scrolls, it shrinks into a compact, rounded bar that floats over the content.

## Reference
`reference/examples.html` → section 04 (scroll inside the frame).

## Header contents (both states)
- Logo (spec 01) linking home
- Main menu: Services (spec 02) · Case Studies · Articles · About (FAQ moves to the footer if space is tight; confirm with client)
- Primary button **"Discuss Your Project"** → Contact page (or the guided form from spec 07)
- Small secondary link for existing clients: **"Remote support"** → `https://keypress.screenconnect.com/`. This replaces the "Join a remote support session" link in the home page body; remove it from there.
- Mobile: logo, menu toggle and the button (the action bar from spec 06 handles phones lower down).

## States
- **At top** (`scrollY ≤ 24px`): full-width bar, white background, bottom border, normal height.
- **Scrolled** (`scrollY > 24px`): add `kp-header--floating` to the header:
  - 10px from the top, side margins so it sits within the content width (max ~1200px, centered), 14px corner radius, 1px border, soft shadow
  - Translucent white background with `backdrop-filter: blur(10px)` (solid white fallback where it isn't supported)
  - Smaller vertical padding; logo scales to ~85%
  - Secondary items (Remote support, and lower-priority menu items if they don't fit) hide
- Transition between states: 450ms, `cubic-bezier(.2,.8,.2,1)`, animating margin, radius, padding, shadow and background.
- Optional: hide the floating header when scrolling down quickly and show it again on any scroll up. Off by default; ask before enabling.

## Implementation
- Header uses `position: sticky; top: 0` (or fixed, with a spacer of equal height so content doesn't jump).
- Detect the threshold with an `IntersectionObserver` on a 1px sentinel at the top of `<body>`, not a scroll listener.
- Account for the WordPress admin bar when logged in (`body.admin-bar` offsets).
- Make sure the services shelf (02) positions correctly under both states.
- `assets/js/kp-header.js`.

## Acceptance criteria
- [ ] Scrolling past 24px smoothly turns the bar into a floating island; scrolling back to the top restores it.
- [ ] No content jumps or layout shift when the state changes.
- [ ] "Discuss Your Project" is visible in both states at every width ≥ 768px.
- [ ] Works with the admin bar showing.
- [ ] Services shelf opens correctly from both states.
- [ ] Reduced motion: states switch instantly.
- [ ] Text in the translucent state meets AA contrast over any page content.
- [ ] "Join a remote support session" is gone from the home page body and reachable from the header.

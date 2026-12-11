# Spec 03: Content eases in on scroll

## Goal
Make the site feel polished and guide the eye down the page: sections and cards fade and rise gently into place as they reach the screen.

## Reference
`reference/examples.html` → section 03 (scroll inside the frame).

## Motion
- From `opacity: 0; transform: translateY(22px)` to rest.
- 700ms, `cubic-bezier(.2,.7,.2,1)`.
- Items in the same group stagger by 90ms each (cards in a grid, steps in the process row, article cards).
- Each element animates **once**. It doesn't reverse when scrolled back up.
- Trigger when 15% of the element is visible (`IntersectionObserver`, `threshold: .15`, `rootMargin: '0px 0px -5% 0px'`).

## Implementation
- A small utility, `assets/js/kp-reveal.js`, plus CSS:
  - Mark elements with `data-kp-reveal`. Mark a group parent with `data-kp-reveal-group` so its direct children stagger automatically (`--kp-i` set by JS for each child).
  - The hidden starting state applies **only** under `html.kp-js` (add the class with a tiny inline script in `<head>` via `wp_head`), so no-JS visitors see everything.
  - Before hiding, check each element's position: anything already in the viewport on load is left visible and **not** animated. This protects LCP and avoids a flash.
  - With reduced motion, add no hidden state at all.
- Apply it across templates:
  - Home: section headings, service cards, platform columns (Accounting/E-Commerce/CRM/ERP), featured case study cards, article cards, proof bar (05) if below the fold.
  - Service pages: section headings and content blocks below the hero.
  - Case study and article archives: the cards.
  - Footer: no.
- Don't animate: the hero, the header, form fields, anything inside the services shelf (02), or long text paragraphs (only their section heading or container).

## Acceptance criteria
- [ ] Scrolling the home page shows each section easing in once, with cards staggering.
- [ ] Nothing above the fold on load is hidden or animated; Lighthouse LCP is no worse than the baseline.
- [ ] JS disabled: everything visible.
- [ ] Reduced motion: everything visible, no movement.
- [ ] Jumping to an anchor or using browser "back" never leaves content invisible.
- [ ] No horizontal scrollbar during animation (translateY only).
- [ ] Editors can add `data-kp-reveal` in the block editor via the "Additional CSS class" field: also support the class `kp-reveal` as an alias.

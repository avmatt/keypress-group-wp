# Spec 05: Proof bar under the hero

## Goal
Put the strongest facts where ad visitors decide whether to stay: directly under the home page hero. Today the 77% repeat-business stat is buried mid-page.

## Reference
`reference/examples.html` → section 05.

## Content (editable in wp-admin)
Four items, each with a **number**, an optional **prefix/suffix** and a **label**:

| Number | Suffix | Label |
|---|---|---|
| 77 | % | of clients return for more projects |
| 20 | + | years building business software |
| 100 | % | U.S.-based engineering team |
| 0 | | offshore hand-offs |

Confirm the "20+ years" and "0 offshore hand-offs" wording with the client before launch.

Store them in an ACF options page ("Site proof") as a repeater (max 4), or, without ACF, four Customizer settings groups. Default to the values above.

## Layout
- Template part `template-parts/proof-bar.php`, included on the home page right after the hero, and reusable by the ad landing pages (spec 09).
- Four columns on desktop with thin dividers; 2×2 on mobile.
- Number large in the display face, brand blue, `font-variant-numeric: tabular-nums`; label small and muted below.
- Remove the old standalone "Repeat Business Rate: ~77%…" blockquote from the home page.

## Count-up
- The first time the bar is 60% visible, each number counts from 0 to its value over 1.3s (ease-out cubic). Items with value 0 don't animate.
- The HTML contains the **final** numbers (good for SEO, no-JS and screen readers); JS swaps in the count at animation time only. Keep the visible width stable during counting (tabular numbers, `min-width` in `ch`).
- Screen readers: the animating number is `aria-hidden`, with the final value in visually hidden text.
- Reduced motion: no count-up.
- `assets/js/kp-countup.js`, written generically (`data-kp-count-to`, `data-kp-count-suffix`) so other sections can reuse it.

## Acceptance criteria
- [ ] Proof bar appears directly under the home hero with the four items.
- [ ] Editing a number or label in wp-admin updates the site.
- [ ] Numbers count up once when scrolled into view; no layout shift while counting.
- [ ] JS off / reduced motion: final numbers shown.
- [ ] Old 77% blockquote removed.
- [ ] 2×2 layout on phones with no overflow.

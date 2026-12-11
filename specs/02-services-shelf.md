# Spec 02: Services "shelf" mega menu

## Goal
Replace the flat 12-item Services dropdown with a full-width panel that groups services by need, so visitors find their problem quickly. A featured case study sits beside the links as proof.

## Reference
`reference/examples.html` → section 02 (toggle "Today" / "Proposed" to compare).

## Content
Four groups:

| Group | Links (existing pages) |
|---|---|
| **Build new** | Custom Software Development · Custom Web App Development · Business Process Automation |
| **Modernize** | Legacy Software Updates & Application Modernization · MS Access Conversions · Business Process Improvement |
| **Connect & report** | 3rd Party App Integration · Business Intelligence |
| **Microsoft stack** | .NET Consulting & Development · Azure Development · Microsoft SQL Development · Microsoft Development & Consulting |

Plus a **featured case study** card: eyebrow "Case study", title, one-line outcome, link. Default: *In-place Modernization (Strangler Fig) of Mission Critical Legacy Software*.

Also add **Customizable ERP** (`/erp/`) to "Build new" if the client agrees. It's in the homepage grid but not the current menu.

## Editing in wp-admin
Build it from the existing WordPress menu so the client can edit it under Appearance → Menus:
- Level 1: "Services"
- Level 2: the four group headings (Custom Link with URL `#`, rendered as headings, not links)
- Level 3: the service pages
- Featured case study: chosen with an ACF field on the "Services" menu item, or failing that a Customizer setting ("Featured case study in Services menu", a post picker of `case_study` posts). Use the post's title and excerpt, or the outcome fields from spec 08 once they exist.

Write a custom `Walker_Nav_Menu` (`class-kp-mega-walker.php`) that renders this structure only for the item with class `kp-mega` (set via the menu item's CSS Classes field). Other menu items render as they do today.

## Behavior: desktop (≥1024px)
- **Open on click** of "Services" (a `<button aria-expanded aria-controls>`) and also on hover with intent: 150ms delay to open, 300ms grace to close so moving the mouse diagonally doesn't close it.
- **Opening:** the panel reveals downward (clip-path, 600ms, `cubic-bezier(.22,1,.36,1)`), then the five columns fade up one after another (45ms stagger, starting 120ms in).
- **Closing:** a quick fold back up (~350ms). Never start opening before a previous close has finished.
- Closes on: Esc (returns focus to the button), click outside, focus leaving the panel, opening another menu.
- Full width of the viewport, aligned to the site's content container, under the header, above page content (z-index), with a soft shadow.
- Keyboard: Tab moves through the links in order; the arrow keys are a bonus, not required.

## Behavior: mobile (<1024px)
- Inside the existing mobile menu, "Services" becomes an accordion: group headings with their links listed below, featured case study last. No full-width panel.

## Acceptance criteria
- [ ] All 12 current service links are present, grouped as above, and editable in Appearance → Menus.
- [ ] Opens and closes smoothly with no jump, including on fast repeated hover and click.
- [ ] Fully usable by keyboard alone; `aria-expanded` updates; Esc works.
- [ ] Works with the floating header (spec 04) in both its states.
- [ ] Mobile accordion works and doesn't push the page sideways.
- [ ] Reduced motion: opens and closes instantly.
- [ ] No-JS: the "Services" item links to a services page (or the panel is reachable by focus via CSS `:focus-within`).

## Out of scope
Icons per service; search inside the menu.

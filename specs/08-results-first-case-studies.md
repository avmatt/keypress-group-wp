# Spec 08: Results-first case study cards

## Goal
A business owner scanning case studies cares about what changed for a company like theirs. Lead each card with the outcome and one number, then the industry and technology. The long descriptive titles stay on the case study page itself.

## Reference
`reference/examples.html` → section 08 (Today vs Proposed).

## New fields on the `case_study` post type
Use ACF if installed, otherwise `register_post_meta` + a simple meta box.

| Field | Example | Notes |
|---|---|---|
| Result number | `40%` | Short; text field so "3x", "$120K" or "2 wks" all work |
| Result label | `faster order processing` | One short line |
| Card headline | `Company-wide KPI dashboards from one trusted data source` | ≤ 70 characters; shown on cards instead of the post title |
| Industry | `Distribution` | |
| Technology tags | `Power BI`, `SQL Server` | Up to 3. Prefer a taxonomy `kp_technology` so tags are reusable; seed with .NET, Azure, SQL Server, Power BI, Dynamics 365, MS Access, HubSpot |
| Client quote (optional) | | Used on the featured card on the home page |

The client supplies the real numbers. **Never invent figures.** Where the result fields are empty, the card falls back to: tags, then the card headline (or post title), with no number.

## Card layout
Template part `template-parts/case-study-card.php`, used everywhere case study cards appear (home "Featured Case Studies", `/case-studies/` archive, the services shelf from spec 02, related case studies on service pages):
1. Image (existing featured image, 3:2, lazy-loaded)
2. Technology tags (small mono chips)
3. Result number (large, brand blue)
4. Result label (muted)
5. Card headline (bold)
6. The whole card is one link to the case study (one link element, not nested links)

## Case study page
Add a results strip at the top of the single template: result number + label, industry, technologies. Keep the full original title as the page `<h1>` (SEO).

## Archive
Optional filter chips by technology on `/case-studies/` (links to the taxonomy archive; no JS needed).

## Acceptance criteria
- [ ] Fields appear on the case study edit screen and save correctly.
- [ ] Cards show number → label → headline when filled in; fall back gracefully when empty.
- [ ] Same card on home, archive and services shelf.
- [ ] One link per card, keyboard focus visible on the whole card.
- [ ] Single case study page shows the results strip; `<h1>` unchanged.
- [ ] Give me a list of the existing case studies with empty result fields so I can ask the client for numbers.

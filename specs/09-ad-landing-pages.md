# Spec 09: Landing pages matched to each ad

## Goal
When the page says exactly what the ad promised, visitors stay, and Google rewards it with better Quality Scores and a lower cost per click. Each ad group links to its own focused page whose headline repeats the search.

## Reference
`reference/examples.html` → section 09 (pick a search to see the match).

## Page template: "Ad Landing Page"
Register a page template (`page-templates/ad-landing.php`) with a focused layout:

1. **Slim header:** logo (linked home), phone number as a tap-to-call link, "Discuss Your Project" button that scrolls to the form. **No main menu**, so there are fewer exits.
2. **Hero:** eyebrow, headline, one-sentence subhead, primary button (scrolls to `#start`), secondary "Call 1-855-KPGROUP". Optional image on the right.
3. **Proof bar** (spec 05 template part).
4. **Three benefits:** icon or number, short title, two sentences each.
5. **How it works:** 3–4 steps specific to the service.
6. **Related case study** card (spec 08), chosen per page.
7. **Guided form** (spec 07, `[kp_project_form]`) with step 1 pre-selected to match the page (e.g. "Modernize an existing system").
8. **FAQ:** 3–5 questions in an accessible accordion, with `FAQPage` schema.
9. **Minimal footer:** address, phone, privacy policy, terms.

All of it editable per page (ACF fields or block patterns). The mobile action bar (06) still shows.

## Page settings per landing page
- Headline, subhead, button label
- Pre-selected form option
- Related case study
- **noindex** toggle, default **on** (these pages exist for ads and shouldn't compete with the service pages in search). Use the SEO plugin's setting if one exists.
- URL under `/lp/` (e.g. a parent page "lp" with children).

## First four pages to create
Create these as drafts with the copy below. The client will review the copy.

| Slug | Ad keyword | Headline | Button | Form pre-select |
|---|---|---|---|---|
| `/lp/access-to-sql-server/` | ms access to sql server | Move your Access database to SQL Server without losing what works | Get a conversion estimate | Modernize an existing system |
| `/lp/legacy-modernization/` | legacy software modernization | Modernize your legacy app one piece at a time, with no big-bang cutover | Book a modernization review | Modernize an existing system |
| `/lp/power-bi-consulting/` | power bi consultant | Power BI dashboards built on data you can trust | Talk to a BI engineer | Better reporting |
| `/lp/custom-erp/` | custom erp software | An ERP shaped around how your business already runs | Discuss your project | Build new software |

Draft the benefits, steps and FAQ for each from the matching existing service page. Don't invent claims, numbers or clients.

## Tracking
- UTM/gclid capture from spec 07 applies.
- `{ event: 'kp_lp_view', lp: '<slug>' }` on load.

## Acceptance criteria
- [ ] "Ad Landing Page" template is selectable in the page editor.
- [ ] Four draft pages exist with the headlines above, each with its form option pre-selected.
- [ ] No main navigation on these pages; phone and form are reachable in one tap.
- [ ] noindex on by default; pages excluded from the XML sitemap.
- [ ] Lighthouse mobile performance ≥ 90 on a landing page (local, production build of assets).
- [ ] FAQ schema validates in Google's Rich Results Test.

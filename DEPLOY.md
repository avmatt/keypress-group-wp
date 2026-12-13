# Deploy notes

Run each spec's migration after deploying the theme. Migrations are idempotent:
run `wp kp migrate NN --dry-run` first to see what will change.

## Spec 02: Services shelf (mega menu)

**Command**

```sh
wp kp migrate 02 --dry-run
wp kp migrate 02
```

What it does, in the menu at the "Navigation Menu" location:

- Services: sets its CSS class to `kp-mega` (drops the old unused icon
  classes). That class is what turns it into the shelf.
- Adds four headings under Services (Custom Links, URL `#`): Build new,
  Modernize, Connect & report, Microsoft stack. It reuses any that exist.
- Moves the 12 service pages under their heading, in the spec's order. Pages
  are found by slug. A page that isn't in the menu gets a warning instead of
  being added.
- Renumbers the menu order. Case Studies, Articles and About stay after
  Services.
- Flushes W3 Total Cache if it changed anything.

It never deletes menu items. Running it again prints "already grouped".

**The same steps by hand** (Appearance > Menus, Navigation Menu), for
example if the menu was edited on production and the migration warns:

1. Screen Options (top right): tick **CSS Classes**.
2. Services item: set **CSS Classes** to `kp-mega`. Leave the URL as `#`.
3. Custom Links: URL `#`, Link Text `Build new`, Add to Menu. Repeat for
   `Modernize`, `Connect & report`, `Microsoft stack`.
4. Nest the four headings one level under Services, in that order.
5. Nest the pages two levels in, under their heading:
   - Build new: Custom Software Development, Custom Web App Development,
     Business Process Automation
   - Modernize: Legacy Software Updates & Application Modernization,
     MS Access Modernization & Migration, Business Process Improvement
   - Connect & report: 3rd Party App Integration, Business Intelligence
   - Microsoft stack: .NET Consulting & Development, Azure Development,
     Microsoft SQL Development, Microsoft Development & Consulting
6. Save Menu.

**Content to enter by hand:** none required. (Since spec 08 the shelf shows
the results-first case study card; the old "Outcome line" field is gone.)
Optional, on the Services menu
item in Appearance > Menus (field group "Services menu: featured case
study", in `acf-json/`; sync it if ACF shows "Sync available"):

- Featured case study. Default: In-place Modernization (Strangler Fig) of
  Mission Critical Legacy Software.
- Label above the title ("Case study"). The whole card is the link, so it
  has no separate "Read the case study" line.

**Pending client decision:** add Customizable ERP (`/erp/`) under Build new.
If they agree: Pages box, add "Keypress ERP – Configurable & Customizable ERP
Software", put it last under Build new, Navigation Label `Customizable ERP`.

**Also:** purge any CDN or host cache after deploying (header markup changed
on every page).

## Spec 04: Floating island header

**Command**

```sh
wp kp migrate 04 --dry-run
wp kp migrate 04
```

What it does:

- Home page (the static front page): removes the navy section that only held the
  "Join a remote support session" button. The link is now in the header. The
  previous version stays in the page's revisions.
- Navigation menu: removes Contact (the header button replaces it) and FAQ.
- Footer menu: adds FAQ, before Privacy Policy.
- Flushes W3 Total Cache.

If the home page markup has been edited on production so that it no longer
matches the parser's output exactly, the migration leaves the page alone and
says so; remove the section by hand in that case.

**Content to enter by hand:** none. Optional: Site Options > Header has the
button label and link and the remote support label and link. Defaults:
"Discuss Your Project" → Contact page, "Remote support" →
https://keypress.screenconnect.com/. The field group is in `acf-json/` and
loads automatically; if ACF shows "Sync available" under Field Groups, sync it.

**Also:** purge any CDN or host cache after deploying, since the header markup
and the home page both changed.

## Spec 01: Animated logo

**Command:** none. No database changes; the logo is theme markup
(`template-parts/logo.php`) and `assets/js/kp-logo.js`.

**Content to enter by hand:** none.

**Also:** purge the page cache (W3 Total Cache) and any CDN or host cache
after deploying, since the header markup changed on every page.

## Spec 06: Mobile action bar

**Command**

```sh
wp kp migrate 06 --dry-run
wp kp migrate 06
```

What it does: Site Options > Footer center, "Phone" row: wraps the number
in a `tel:` link (`tel:+18555747687`, taken from the digits in that row) so
it dials on phones and reports `kp_call_click` with `location: footer`. The
previous value is saved in the `kp_06_footer_center_backup` option. Flushes
W3 Total Cache. Running it again prints "already a link".

If the footer text was edited on production and has no "Phone" row, the
migration warns and changes nothing. By hand instead: Site Options, Footer
center, select the phone number, insert link `tel:+18555747687`, Update.

The bar itself is theme code (`inc/mobile-bar.php`,
`assets/css/kp-mobile-bar.css`, `assets/js/kp-mobile-bar.js`,
`assets/js/kp-track.js`) and needs no database changes.

**Content to enter by hand:** none required. Optional: Site Options >
Mobile action bar (field group in `acf-json/`; sync it if ACF shows "Sync
available"):

- On/off switch. Default: on.
- Phone number. Default: 1-855-574-7687 (dials `tel:+18555747687`).
- Call label ("Call") and Discuss label ("Discuss Your Project").
- Discuss link. Default: the header button's link (Site Options > Header),
  which defaults to the Contact page. **When spec 07 ships**, point the header
  button (or this field) at the guided form page; the bar then hides on that
  page automatically.

The bar never shows on the Contact page or on the page the Discuss link
points to.

**GTM (Matt / whoever owns GTM-NB9MFWK):** the site now pushes
`{ event: 'kp_call_click', location }` for every `tel:` link (`mobile_bar`,
`header`, `footer` or `content`) and `{ event: 'kp_cta_click', location:
'mobile_bar' }`. Add Custom Event triggers for both, plus a Data Layer
Variable for `location`, before checking them in GTM Preview.

**Also:** purge the page cache (W3 Total Cache) and any CDN or host cache
after deploying, since every page's markup changed.

## Spec 03: Scroll reveal

**Command:** none. No database changes. The markers come from theme code
(`inc/reveal.php`, a `render_block` filter on Pages) plus
`assets/js/kp-reveal.js` and `assets/css/kp-reveal.css`.

**Content to enter by hand:** none. Optional: editors can make any block ease
in by adding `kp-reveal` (or `kp-reveal-group`, so its children stagger) in
the block's Advanced > Additional CSS class(es).

**Also:** purge the page cache (W3 Total Cache) and any CDN or host cache
after deploying, since every page's markup changed.

## Spec 05: Proof bar

**Command**

```sh
wp kp migrate 05 --dry-run
wp kp migrate 05
```

What it does:

- Home page (the static front page): removes the old "Repeat Business Rate:
  ~77%…" quote, the two separators around it and the spacer after it (so the
  gap stays one spacer high). The previous version stays in the page's
  revisions. Running it again prints "already removed". If the quote isn't a
  top-level Quote block on production, the migration warns and changes
  nothing; delete it by hand in the editor instead.
- Site proof: fills the proof bar list with the four default items, so the
  client sees real rows to edit. Only if the list was never saved.
- Flushes W3 Total Cache if it changed anything.

The bar itself is theme code (`inc/proof-bar.php`,
`template-parts/proof-bar.php`, `assets/css/kp-proof-bar.css`,
`assets/js/kp-countup.js`). It is added right after the home page hero (the
first Cover block) at render time; the page content is not edited for that.

Editors can also add it to any page as the **Proof bar** block (Design
category, once per page). It has no settings: it always shows the Site proof
items. If someone adds the block to the home page too, the automatic one
after the hero is skipped, so it never shows twice.

**Content to enter by hand:** none required. **Site proof** (new item in the
wp-admin menu; field group in `acf-json/`, sync it if ACF shows "Sync
available") has up to four rows: icon, optional number with prefix/suffix
(counts up), title, optional line under the title. Defaults:

- Team icon: **100% U.S.-Based Development Team**
- Microsoft icon: **Microsoft-Focused**, (.NET, Azure, SQL Server)
- Trophy icon: **20+ Years**, Experience
- Bar chart icon: **77% Repeat Business**, Long-term client relationships

**Before launch (client):** confirm the "20+ Years" figure.

**Also:** purge the page cache (W3 Total Cache) and any CDN or host cache
after deploying, since the home page markup changed.

## Spec 07: Guided project form

**Before deploying: HubSpot (someone with HubSpot Marketing access).**
Submissions go to the existing Contact form in HubSpot, which currently
requires fields the new form doesn't always have. Without this change,
inquiries without a last name or company are still saved and emailed, but
don't reach HubSpot.

1. HubSpot > **Marketing** > **Forms**.
2. Open the Contact form: its editor URL contains
   `5da62cb5-180f-4dfb-bab4-ac43d878e0ec`.
3. Click the **Last name** field and turn **Required** off.
4. Do the same for **Company name** and **How can we help?**.
5. **Update** (top right) and confirm.

**Command**

```sh
wp kp migrate 07 --dry-run
wp kp migrate 07
```

What it does:

- Contact page: replaces the HubSpot form embed (the HTML block loading
  `js.hsforms.net`) with a Shortcode block, `[kp_project_form]`. The blue
  section and columns around it stay. The previous version stays in the
  page's revisions. If the page was edited so the embed can't be found
  exactly once, it warns and changes nothing: replace the block by hand.
- "Discuss Your Project" links: if Site Options > Header or > Mobile action
  bar has a saved link to the Contact page, adds `#start`. Unsaved links
  already use the new default, `/contact/#start`.
- Answer options: saves the default options as rows in Site Options >
  Project form > Answer options (only lists never saved), so editors start
  from real rows.
- Flushes W3 Total Cache if it changed anything.

The form itself is theme code (`inc/project-form.php`,
`template-parts/project-form.php`, `assets/js/kp-project-form.js`,
`assets/js/kp-attribution.js`, `assets/css/kp-project-form.css`). Each
submission is saved as a private **Lead** in wp-admin (Editors and
Administrators only), sent to HubSpot with the visitor's `hubspotutk`
cookie, and emailed.

**Check on production:**

- HubSpot sending only happens when `wp_get_environment_type()` is
  `production`, which is the default when `WP_ENVIRONMENT_TYPE` isn't set. A
  staging site should set it to `staging` so tests don't create contacts.
  Each lead shows its HubSpot status ("sent", "skipped …" or the error).
- Send one real test inquiry and check that the email arrives. If the host
  doesn't deliver `wp_mail()`, the lead is still saved; set up SMTP.

**Content to enter by hand** (Site Options > Project form; field group in
`acf-json/`, sync it if ACF shows "Sync available"):

- **Email new inquiries to:** the sales inbox (Matt / Keypress to supply).
  Until saved, inquiries go to the site admin address. Saved empty = no
  email (leads are still stored and sent to HubSpot).
- Spam limit: past 5 valid inquiries from one IP address in 10 minutes,
  further ones are still saved under Leads (HubSpot column "held") but not
  emailed or sent to HubSpot; the inbox gets one "Project inquiries held"
  email. If that happens with real leads, the site may be behind a proxy
  that hides visitor IPs: ask the host to pass the real IP to PHP.
- Optional, **Answer options** tab: reword, reorder, add or remove the
  options for the three choice questions. Each option gets a fixed code
  when first saved (shown read-only); GTM receives it as `need`, so
  rewording keeps Google Ads reports consistent. Removing every option of a
  step 2 question hides that question.
- Optional: confirmation heading/text, step headings, button label. Defaults
  are the spec's wording. Note the confirmation promises "within one
  business day" while the thank-you page says "usually within ~4 hours";
  the client should pick one.

**GTM (whoever owns GTM-NB9MFWK):**

- The form pushes `{ event: 'kp_form_step', step }` (1, 2, 3) and, once per
  successful submit, `{ event: 'generate_lead', form: 'project', need }`.
- **After submit** is set to "Go to the thank-you page" by default, so a
  Google Ads conversion that fires on the `/contact-thank-you/` page view
  keeps working. To move to the spec's in-place confirmation: add a Custom
  Event trigger for `generate_lead`, fire the Google Ads conversion tag on it
  (and stop firing it on the thank-you page view, or it counts twice), check
  it in GTM Preview, then set Site Options > Project form > After a
  successful submit to "Confirmation in place".

**Also:** purge the page cache and any CDN or host cache after deploying
(the header link changed on every page).

## Spec 08: Results-first case study cards

**Command**

```sh
wp kp migrate 08 --dry-run
wp kp migrate 08
```

What it does:

- Creates the technologies (Case Studies > Technologies): Power BI, MS
  Access, Dynamics 365, HubSpot, Azure, SQL Server, .NET. Existing ones are
  kept.
- Case studies with **no** technology yet get up to three, taken from tags
  already on them (`MS-SQL`/`SQL` -> SQL Server, `C#.Net`/`VB.Net` -> .NET,
  `Azure*` -> Azure, `Power BI`, `MS Access*`/`AccessToAzure` -> MS Access)
  or "HubSpot" in the title. Case studies that already have technologies are
  never touched. Editors should check them.
- Flushes rewrite rules (new archives at `/case-studies/technology/<slug>/`)
  and W3 Total Cache.
- Fills in the three results the case studies already state in their own
  text, only where the result number is still empty: ticket processing
  "~6x less manual labor in ticket processing", manual data entry "~40%
  reduction in manual labor", Strangler Fig modernization "0 downtime
  during or after modernization". The client should confirm these.
- Also fills four **placeholders**: size or scale figures from the case
  study text, not results. "450+ clinics reporting from one BI app" (BI for
  the audiology retailer), "2 core systems joined in one data warehouse"
  (Power BI data warehouse), "200+ clinics moved to telehealth during
  COVID" (telehealth platform), "100K+ calls a year with the caller's
  account on screen" (customer experience). The report lists them as
  "real result (placeholder shown)" until someone replaces the number.
  The client should replace them with real results, or confirm them as
  they are (the 200+ label assumes every clinic used the platform).
- Prints the published case studies that still miss a result number, label,
  card headline or industry. No other figures are filled in.

The rest is theme code: `inc/case-studies.php`,
`template-parts/case-study-card.php`, `template-parts/case-study-results.php`,
`taxonomy-kp_technology.php`, `assets/css/kp-case-studies.css`. Every Getwid
"Custom Post Type" block listing case studies (home, `/case-studies/`,
service pages) is drawn with the new card at render time, using the block's
own settings (count, order, category/tag filter); page content is not
changed. The home page's first card is the wide featured card. Lists with
Getwid pagination turned on are left as they were (none today).

**Content to enter by hand (client supplies, editor enters):** on each case
study, box "Case study card and results" (field group in `acf-json/`; sync
it if ACF shows "Sync available"):

- **Result number** (e.g. `40%`, `3x`, `$120K`, `2 wks`) and **Result
  label** (e.g. "faster order processing"). Real figures only. Without a
  number the card shows technologies and headline, no number.
- **Card headline**, 70 characters max. Empty = the full title.
- **Industry**, e.g. Distribution.
- **Technologies**, up to 3 (pre-filled by the migration).
- Optional **client quote** + attribution, shown on the featured home card.

The migration's output lists what is still missing per case study.

**Also:** purge the page cache and any CDN or host cache after deploying
(the Services shelf in every page's header changed). If
`/case-studies/technology/power-bi/` gives a 404, re-save Settings >
Permalinks.

## Spec 10: "Is it time to modernize?" quiz

**Run:**

```
wp kp migrate 10 --dry-run
wp kp migrate 10
```

**What it does:** creates and publishes the page `/modernization-quiz/`,
holding a navy section with `[kp_modernization_quiz entry="page"
heading="h1"]` and a Yoast meta description. If a page with that slug
already exists it is left alone (with a warning if it lacks the quiz). Safe
to run again.

**Content and settings:**

- **Site Options > Modernization quiz** (field group in `acf-json/`; sync
  it if ACF shows "Sync available"): wording and points of every question
  and answer, results, risk flags, screen text, entry-point text, the
  result email and the booking link. Optional: every field shows its
  default (from `inc/quiz-config.php`) and an empty field uses it. Adding,
  removing or reordering questions/answers, score bands and colours stay in
  `inc/quiz-config.php`. Reword, don't repurpose: the counts and stored
  leads refer to answers by position.
  Booking link: empty = the project form on the Contact page, with
  `?need=modernize&system=…&quiz_score=N#start`, which pre-selects the
  answers in that form and adds the quiz score to the inquiry.
- Quiz leads use the spec 07 settings: notifications go to Site Options >
  Project form > "Email new inquiries to" (subject
  `Quiz lead: {verdict} ({email})`), and they're saved under Leads (title
  "Quiz: …", source "Quiz").
- **HubSpot:** quiz leads are sent to the same HubSpot form as project
  inquiries (production only), with only an email address and the quiz
  summary in "How can we help?". If **First name** is required in that
  HubSpot form, HubSpot rejects them: the lead's HubSpot status shows the
  error. Make First name optional, or tell us to stop sending quiz leads.
- **Email delivery (SMTP), before launch:** the quiz result email (to the
  visitor) and the "Quiz lead" and project-form notifications (to Keypress)
  all go through WordPress's `wp_mail()`. The site has no SMTP plugin, so
  on production they go out through the host's PHP mail, usually from
  `wordpress@keypressgroup.com`, without SPF/DKIM. Visitors' inboxes are
  likely to put them in spam or drop them.
  1. Install an SMTP plugin (e.g. WP Mail SMTP or FluentSMTP; a plugin
     setting, not theme code).
  2. Connect it to a real sending service the domain controls (Microsoft
     365, Google Workspace, SendGrid, Postmark…) and send from an address
     on keypressgroup.com, e.g. `hello@keypressgroup.com`.
  3. Add the service's SPF and DKIM records (and a DMARC record) to the
     keypressgroup.com DNS.
  4. Test: take the quiz on production and email yourself the result
     (check it reaches a Gmail and an Outlook inbox, not spam), and check
     the "Quiz lead" notification arrives. The lead's "Result email to
     visitor" field shows "sent" or "failed"; "sent" only means the server
     accepted it.
  Leads are saved under Leads and sent to HubSpot even when email fails.
  Locally, Local catches all mail in Mailpit (Local > Tools > Mailpit).
- Spam: at most 5 emailed results per IP address per hour; after that the
  visitor is asked to try later or call, and nothing is sent or saved.
- Completed quizzes (with or without email) are counted anonymously per
  result: Leads > Quiz results.
- To add the quiz anywhere else: the "Modernization quiz" block pattern
  (Keypress category), or a Shortcode block with `[kp_modernization_quiz]`.

**GTM (whoever owns GTM-NB9MFWK):** new events, visible in GTM Preview:
`kp_quiz_start { entry }` (page, hero, article, slidein, lp),
`kp_quiz_answer { q }` (1–6), `kp_quiz_complete { score, verdict }` (score
0–12; verdict good, aging or modernize), `kp_quiz_book_click`, and
`generate_lead { form: 'quiz' }` when a result is emailed. If the existing
Google Ads conversion listens for every `generate_lead`, filter it on
`form` so quiz emails are counted separately if they should be.

**Entry points** (no migration needed; all theme-side):

- Home hero: "Take the 60-second quiz →" under the headline (added at render
  time; the hero has no button, so the link stands alone).
- End of every article: a tinted card linking to the quiz page.
- Slide-in on articles and on every page listed under Services in the main
  menu: after 50% scroll or 30 seconds, once per session, hidden for 7 days
  after Close or an answer. Never on Contact, the quiz page, pages with the
  project form or the quiz, or ad landing pages under `/lp/`. Answering
  opens the full quiz in a modal at question 2.
- Ad landing pages (spec 09, not built yet): add the "Modernization quiz
  (landing page)" block pattern above the form; it reports `entry: 'lp'`.
- Wording of the link, card and slide-in: Site Options > Modernization
  quiz > Where it shows up.

**Also:** purge the page cache after deploying (the home page and every
article changed).

## Theme refresh: templates (fix/theme-templates)

**Run:** nothing. No database changes.

**By hand (optional):** Site Options > Page not found: heading and text of
the 404 page. Defaults are built in.

**Also:**
- `footer.php` no longer contains the host's "performance monitoring"
  scripts (`img1.wsimg.com`, pasted in twice after `</body>`). If the host
  re-adds them on deploy, ask hosting support to turn the monitoring off.
- Category and tag pages now list articles and case studies (they share
  those taxonomies). Yoast still marks them noindex.
- Purge the page cache after deploying (the footer changed on every page).

## Theme refresh: self-hosted assets (perf/self-host-assets)

**Run:** nothing. No database changes.

**Also:**
- Bootstrap CSS (4.6.2), Font Awesome (5.15.4) and Raleway now load from
  the theme (`assets/vendor/`), not from CDNs. The theme loads no jQuery
  and no Bootstrap JS (the mobile menu uses `assets/js/kp-nav-toggle.js`);
  plugins that need jQuery load WordPress's own.
- If a Content-Security-Policy header is set on the server, the
  `stackpath.bootstrapcdn.com`, `fonts.googleapis.com`, `fonts.gstatic.com`,
  `use.fontawesome.com`, `ajax.googleapis.com`, `cdnjs.cloudflare.com` and
  `cdn.jsdelivr.net` entries can be removed.
- Purge the page cache and any CDN cache after deploying.

## UI refresh A: hero, closing call to action, footer, type (feature/ui-a-cta-type)

**Command**

```sh
wp kp migrate 11 --dry-run
wp kp migrate 11
```

What it does:

- Replaces the first Cover block with the new **Hero** block
  (`acf/kp-hero`) on 16 pages:
  - Home: the mockup headline and subhead, with the quiz card.
  - The 12 service pages: their headline, a drafted subhead, the project
    starter card and a case study result line.
  - Case Studies, Articles and About: no card.
  - Each hero keeps the Cover's image.
- Fixes two headlines:
  - Integration page: it had no `<h1>`.
  - .NET page: it read ".NET Consultants.NET Software Development".
- The old Cover's markup is saved in the page's `_kp_pre_hero_cover` post
  meta, and WordPress keeps a revision. To undo a page, restore the
  revision before the migration.
- Turns on "Hide the closing call to action" on every page, article and
  case study whose last block has a button to the Contact page ("Need …?
  Yes, let's talk"). That was 22 locally: most case studies, Pricing, the
  development process page, and the custom software, Azure, SQL and
  Microsoft pages. Pages where it is already set either way are skipped.
- Creates the "Footer legal" menu (Privacy Policy, Terms of Use) in the new
  "Footer legal links" location, and removes those two links from the
  footer menu.
- Recolours brand-blue (`#4d93d8`) section backgrounds that have white or
  light grey text to the action blue (`#1f5fbf`). That text is 3.2:1 on
  the brand blue (below AA) and 6.3:1 on the action blue. Sections with
  dark text keep the brand blue, where dark text is 4.8:1 (it would be
  2.5:1 on the action blue). Locally this changed the two Access articles'
  testimonial sections.
- Idempotent. A page whose hero is already in place is skipped, and so is
  an existing legal menu. Pages and case studies are found by slug.

**By hand (review on production, Matt / marketing):**

- **Hero subheads** on the service pages, Case Studies, Articles and About
  are drafts. Edit them in each page's Hero block (Text tab).
- **Hero photos** are the pages' old Cover images, as stand-ins. Replace
  them in the Hero block (Photo and card tab). Use a landscape photo, at
  least 1600px wide, with the subject on the right.
- **Result line** under the buttons (Buttons tab): pick a different case
  study, or clear the field to hide it. It only shows for a published case
  study that has a result number.
- **Closing call to action** (Site Options > Closing call to action):
  heading, text and buttons. The default text is placeholder copy.
- **Home page:** the old "take the quiz" link under the headline (spec 10,
  Site Options > quiz entry text) no longer shows. The quiz is in the hero
  card now.

**Also:**

- **One set of blues**, defined in `:root` in `style.css`. Every component
  now uses these:
  - Navy `#002649`: headings and dark surfaces.
  - Action blue `#1f5fbf`: every primary button (the header CTA included),
    links and accents. Hover is `#184f9f`.
  - Brand blue `#4d93d8`: the logo, large highlighted text and graphics.
  - Tint `#eaf2fb`, surface `#f7fafd` and line `#d6e1ee`: light
    backgrounds and borders.
- The block editor's colour palette offers these blues.
- The Cookie Notice button is overridden to the action blue. The brand blue
  rule in Customizer > Additional CSS (`.cn-button.bootstrap`) can be
  deleted on production (optional).
- The footer is navy, with a light logo (`assets/images/logo-keypress-light.svg`).
- Site-wide style changes:
  - New heading sizes.
  - 18px body text on phones.
  - Text links in the action blue (`#1f5fbf`).
  - Block buttons restyled: blue fill, or outline in the section's text
    colour.
  - Article and case study text in a 780px column.
- Purge the page cache after deploying.

## UI refresh B: article cards (feature/ui-b-articles)

**Command**

```sh
wp kp migrate 12 --dry-run
wp kp migrate 12
```

Stores each existing article's reading time (post meta `_kp_read_min`).
Articles store it themselves when saved after the deploy. Idempotent: an
article whose stored value matches its last edit is skipped. Without it the
cards still work; they count words on each uncached page view.

**What changes:**
- Every Getwid "Custom Post Type" list of articles is drawn as cards by the
  theme:
  - the home page's Featured Articles
  - `/articles/`, where the newest article is a wide featured card
  - the Legacy page
  - "Check out these articles" at the end of each article
- Each card shows the image, topic, reading time, title and a three-line
  summary.
- The lists' settings in the editor still apply: picked articles (in the
  order picked), tags, count, and "exclude current post".
- Each article's hero shows the topic and reading time under the headline.
- Phones: content side padding drops from 50px to 20px site-wide, and page
  titles set at a fixed size with Getwid's heading block (article and case
  study heroes) follow the `h1` scale below 992px.

**By hand (optional, marketing):**
- **Card summary:** the article's Excerpt, in the editor's sidebar.
  Without one, the card uses the first full paragraph.
- **Topic:** the "Article card > Topic" field in the sidebar. Without one,
  it is worked out from the tags: MS Access, Data & BI, Modernization or
  Small business.

**Also:**
- Purge the page cache after deploying.

## UI refresh C: service page components and Contact (feature/ui-c-services)

**Command**

```sh
wp kp migrate 13 --dry-run
wp kp migrate 13
```

What it changes (pages found by slug, sections by their heading; anything it
can't find is reported and skipped):

- **Numbered steps** (CSS class `kp-steps`): "How we can help" on MS Access
  Modernization, "The Keypress process for Custom Software Integration", and
  the steps on Custom Software Development Process (`kp-steps--list`: one
  column with a line between the numbers). The number replaces each step's
  icon.
- **Capability cards** (`kp-capabilities`): the Accounting / E-Commerce / CRM
  / ERP columns on the home page and Legacy Software Support. Two per row on
  phones, four on desktop.
- **Contact:** the blue band around the project form becomes the form beside
  a "Prefer to talk?" panel (`[kp_contact_aside]`) on a light background.
  Only when that band holds nothing but spacers, columns and the form: if
  someone added text or an HTML block to it, the migration warns and leaves
  Contact alone. Then, in the block editor, put a Shortcode block with
  `[kp_contact_aside]` in a column beside the form, and add the class
  `kp-contact` to the Group for the light background. The old Contact
  content is kept in the option `kp_migrate_13_contact_backup`.

Idempotent: a section that already has its class, or a Contact page that
already has the panel, is left alone.

No migration needed:

- On phones, Getwid icon-box headings set to the editor's "Large" size are
  1.4rem instead of 36px everywhere (pages, case studies, articles), and
  icon-left boxes can shrink, so long headings no longer push the page
  wider than the screen.
- Long checklists on pages (6 or more short items, at the top level and not
  inside a column, cover or Getwid block) are set in two columns from
  768px, three for 12 or more very short items.

**Content entered by hand (optional)**

- Site Options > **Contact page**: heading, phone, and the "What happens
  next" steps. The defaults use what the site already says: a reply within
  one business day (the project form's confirmation) and a free 30-minute
  review with a U.S.-based engineer (the quiz results). Marketing should
  confirm the third default step: "You get our ideas and a rough estimate
  before you commit to anything."
- Editors can use the same layouts on other pages: in the block editor,
  select a Group of icon boxes (or Columns of icon boxes) and add `kp-steps`
  (or `kp-capabilities`) under Advanced > Additional CSS class(es). Both
  work on navy and on white sections.

**After deploying:** purge W3 Total Cache.

## UI polish: header, service cards, featured case study, inline form (feature/ui-d-polish)

**Command**

```sh
wp kp migrate 14 --dry-run
wp kp migrate 14
```

Adds the CSS class `kp-service-cards` to the five service icons under the
proof bar on the home page (found by their first heading, "Custom Software
Development"). Idempotent.

No migration needed:

- **Header:** the floating island spans the window less a side margin
  (12px on phones, 20px from 576px, 32px from 992px, 48px from 1200px)
  instead of stopping at 1320px, and the logo is smaller while floating.
- **Featured case study:** every case study list (home, Case Studies,
  service pages, technology pages) leads with its first case study as a
  wide card: photo (with the client quote over it, when there is one),
  headline, summary and link, and the technologies with the result. The
  summary is the case study's Excerpt, or else its first full paragraph
  under "Solution".
- **Inline project form:** in page content, a Buttons block whose buttons
  all go to /contact/ (the "Yes, let's talk" buttons on 38 case studies,
  articles and pages) shows the project form instead, once per page. The
  closing band holds the form too; below content that ends with the
  inline form there's no band, and where the form is mid-page (ERP, MS
  Access, .NET: an FAQ follows) the band keeps its buttons. The header, mobile bar and hero
  "Discuss Your Project" buttons jump to the form on the page when there
  is one. Contact is unchanged.
- **Home page articles:** compact cards (small photo, title, topic, date),
  two by two for four articles, with "View all articles" beside the
  section heading.
- **Quiz:** the A/B/C letters show from the first question. The home
  page quiz card's result opens on the quiz page
  (/modernization-quiz/?from=hero&a=…), where there is room for it;
  `kp_quiz_complete` fires there, once.

**Content entered by hand (optional)**

- To keep a particular "let's talk" button as a button: in the block
  editor, give its Buttons block the class `kp-keep-button` (Advanced >
  Additional CSS class(es)).
- Site Options > Closing call to action > **Show the project form in the
  band**: on by default; off brings back the two buttons.
- Case studies: an **Excerpt** gives the featured card a better summary,
  and a **Client quote** shows over the photo. Recommended: an Excerpt on
  the newest case study (Custom BI Software Helps Leadership…), which
  leads the home page and /case-studies/ (marketing to write it).

**After deploying:** purge W3 Total Cache.


## Home alignment and arrow icons (feature/ui-e-home-align)

**Run:** `wp kp migrate 15` removes the divider line above the home page's
articles (the Separator right before the article list). Safe to run again.

**No migration needed (theme only):**
- The proof bar's background stays full width; its items now line up with
  the content column, as do the five service cards and the four
  capability cards.
- Every text arrow (→) in theme output is now an arrow icon (inline SVG in
  the link's colour): hero, closing band, case study links, "View all
  articles", quiz links, "Learn more". A "→" typed at the end of a quiz
  link text in settings is replaced by the icon.

**After deploying:** purge W3 Total Cache.

## Page content polish (feature/ui-f-page-styling)

**No migration and no content changes.** Theme only: `assets/css/kp-content.css`
and `inc/content-polish.php` restyle the blocks already in the pages:
- Older pages' cover heroes: left-aligned on the content column, navy gradient,
  same title size as the Hero block (Thank-you keeps a centred title).
- Bands and tables in the brand blue (#4d93d8, which fails AA with white) use
  the palette; every table gets one style (navy header row, light stripes,
  rounded border; wide tables scroll sideways on phones).
- Lists, quotes, grey boxes, navy text boxes, Getwid icon boxes and the old
  Cards block (process steps) match the newer cards.
- FAQ page questions get rules and smaller titles; Yoast FAQ blocks become cards.
- About: team members become a grid of cards (a render filter adds
  `kp-team-member`); empty spacer-only bands are hidden.
- Blog listing (/insights/, topics, tags, search): cards, two across, with
  topic chips.
- Even spacing: Spacer blocks of any height become one rhythm (64px next to
  coloured sections and at the top and bottom of the content, 32px between
  blocks; 48/40 on smaller screens); no gap between two coloured sections;
  coloured bands get the same padding. Horizontal dividers and empty
  paragraphs are hidden.

**After deploying:** purge W3 Total Cache.

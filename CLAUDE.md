# Keypress theme: working notes for Claude Code

This is the custom WordPress theme for keypressgroup.com, a U.S.-based custom business software firm (Microsoft stack). We are modernizing the site to convert visitors from paid ads. Each change is described in `specs/NN-*.md`. Work on one spec at a time.

## Site facts

- Local URL: `http://keypressgroup.local` (siteurl/home are http)
- Build command for theme assets: none, plain CSS/JS
- Phone number: 1-855-574-7687 (displayed as 1-855-KPGROUP)
- Booking link for the free review call: Contact page until decided
- **Contact form:** HubSpot embed, no WordPress plugin. Portal `9491597`, form `5da62cb5-180f-4dfb-bab4-ac43d878e0ec`, in an HTML block on the Contact page (ID 2032). The HubSpot tracking script is hard-coded in `footer.php`. Thank-you page: `/contact-thank-you/` (ID 2044).
- **ACF Pro:** active. Existing field groups (Theme Options on the "Site Options" page, Cards Block, Image Hover Block) live in the database only. Every new field group goes in ACF Local JSON (`acf-json/` in this theme) so it deploys with the theme.
- **Custom post types:** `case-study` (hyphen; the specs say `case_study`) and `article`, registered in the Custom Post Type UI plugin, not the theme. Both have `has_archive: false` and share the core `category` and `post_tag` taxonomies. `/case-studies/` and `/articles/` are Pages that list posts with Getwid's `getwid/custom-post-type` block; cards use the Getwid template part "Case study - two column" (ID 2114).
- **Other plugins that matter:** Getwid (cards, icon boxes and its own scroll animations, e.g. `data-animation="zoomBig"` on the home service cards), Yoast SEO (use it for noindex, sitemaps and FAQ schema), W3 Total Cache (page cache off locally; nonces in cached pages expire), Ultimate Blocks, Redirection, Plausible, Cookie Notice, WPCode.

## How the theme is built

- Templates: `header.php`, `footer.php`, `singular.php` (all pages, case studies and articles: only `the_content()`, no title), `index.php` (blog/category/tag listing with a "Keypress Blog" hero), empty `404.php`. No `front-page.php`, `page-*.php`, `template-parts/`, `inc/` or `page-templates/` yet; create them as needed.
- Page layouts are **block content in the database**, not templates. The home page (ID 2203) is a Cover hero, Getwid icon boxes, columns and groups. Every case study and article has its own `<h1>` inside a Cover block in its content.
- The theme's existing extension pattern is **ACF blocks** (`acf_register_block_type` in `functions.php`).
- Header: Bootstrap 4 `navbar fixed-top`, with `body { padding-top: 65px }`. The logo is a CSS background (`logo-keypress-sdg-dark.png`) on `span.navbar-brand`, not an `<img>`. The menu is a hand-written loop over `wp_get_nav_menu_items()` (two levels, ignores CSS classes, unescaped). Moving to `wp_nav_menu()` with a `kp_` walker is expected for specs 02/04. **Decision:** the navbar breakpoint moves from `md` (768px) to `lg` (992px).
- Assets: Bootstrap 4.1 CSS/JS, jQuery 3.3.1, Popper, TypeIt, Font Awesome 5.1 and Raleway are loaded from CDNs, hard-coded in `header.php`/`footer.php`, as is `style.css`. The only existing JS is `assets/js/script.js` (jQuery). The only enqueue in `functions.php` is the login stylesheet.
- Existing functions are prefixed `custom_`; leave them alone unless a spec touches them.

## Reference material

- `reference/examples.html`: the approved concept page with a working demo of every spec. Open it in a browser. Match its behavior and timing; restyle to the site's own fonts (Raleway) and colors.
- `reference/logo.svg.html`: the traced Keypress logo as inline SVG (used by spec 01). Prefix its IDs with `kp-` when inlining.
- `reference/logo-animation.js`: the approved logo animation code (used by spec 01).

## Before writing code

1. Read the whole spec and the matching section of `reference/examples.html`.
2. Explore the theme files above, the relevant page content (block markup in the local DB) and the menus. Find the existing way of doing things and follow it.
3. If the spec's assumptions don't match the code or content, stop and tell me what you found and what you propose before building.

## Content and settings changes

Page content, menus and plugin settings live in the database and don't deploy with the theme. Prefer theme-side mechanisms (ACF blocks, shortcodes, `render_block` / `the_content` filters, options pages) where they fit.
- Never rely on manual wp-admin changes for structure. Anything a spec needs in the database
  (menus, pages, terms, options, form setup) must be created by an idempotent WP-CLI command
  in `inc/cli/` (`wp kp migrate <spec-number>`), safe to run more than once.
- Use ACF Local JSON (`acf-json/` in this theme) for every field group.
- Every option has a sensible default in code so the site works before anyone edits settings.
- For each spec, add an entry to `DEPLOY.md`: the migrate command to run, plus any content
  someone must enter by hand on production (what, where, who supplies it).
- WP-CLI isn't on the system PATH. Run it locally through Local's "Open site shell".

## Rules

- **Only change files inside this theme folder.** Database changes go through `wp kp migrate` (see above), run locally. Don't edit WordPress core or plugin files. If a plugin needs configuring, write the steps for me in your summary.
- **Never connect to or change the production site or its database.**
- Prefix new PHP functions, hooks, handles, options and CSS classes with `kp_` / `kp-`.
- Vanilla JS, no jQuery for new code, no new frameworks or CDN libraries. Bootstrap 4 and jQuery are already loaded and used by the navbar: reuse Bootstrap's grid and utility classes in markup. One small file per feature in `assets/js/`, enqueued from `functions.php` with `wp_enqueue_script( ..., [ 'strategy' => 'defer', 'in_footer' => true ] )` and `filemtime()` as the version.
- CSS: the theme has only `style.css`, hard-linked without a version. When first touching CSS, enqueue it from `functions.php` with `filemtime()` (and remove the hard-coded `<link>`); a separate `kp` stylesheet is fine for larger features. Define `--kp-navy: #002649; --kp-blue: #4d93d8` (the existing `.bg-navy` / `.bg-blue` utilities use other values; leave them).
- Escape all output (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`), including in existing code you touch. Sanitize all input. Use nonces on any form or AJAX/REST request.
- Text a client would want to edit (headlines, numbers, links) must be editable in wp-admin, using ACF (Local JSON, with defaults in code). Don't hard-code it in templates.
- **Lead forms (specs 07, 10):** build the steps in the theme and submit server-side to the HubSpot Forms API v3 (portal 9491597), passing the `hubspotutk` cookie, and also save a `kp_lead` post as a backup. Open question: does GTM fire the Google Ads conversion on `/contact-thank-you/`? Confirm before removing the page reload.

## Quality bar for every spec

- **Works without JavaScript:** content is visible and links work, only without motion.
- **Respects `prefers-reduced-motion`:** no movement, just the final state.
- **Accessible:** keyboard operable, visible focus, correct ARIA, no focus traps, WCAG AA contrast.
- **No layout shift:** reserve space for anything that animates in. No hiding above-the-fold content behind animations (it hurts LCP).
- **Responsive:** test at 375px, 768px and 1280px.
- **Analytics:** where a spec lists events, push them to `window.dataLayer` (GTM container GTM-NB9MFWK, inline in `<head>`, so it normally exists). Push only when `dataLayer` exists.
- No PHP warnings in `wp-content/debug.log` (requires `WP_DEBUG`, `WP_DEBUG_LOG` and `WP_DEBUG_DISPLAY false` in the local `wp-config.php`; Matt sets this, it's outside the theme), no console errors.

## Git

- Branch per spec: `feature/NN-short-name`.
- Small commits with clear messages.
- When done, give me: files changed, the `DEPLOY.md` entry (migrate command + hand-entered content), and how to test it.

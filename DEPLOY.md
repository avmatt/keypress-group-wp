# Deploy notes

Run each spec's migration after deploying the theme. Migrations are idempotent:
run `wp kp migrate NN --dry-run` first to see what will change.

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

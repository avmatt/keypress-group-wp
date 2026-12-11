# Vendor files

Self-hosted copies of third-party assets, taken from the npm registry (each
tarball checked against the registry's sha512 integrity hash). Do not edit;
replace the files to upgrade.

| Folder | Package | Version | License |
|---|---|---|---|
| `bootstrap/` | `bootstrap` (`dist/css/bootstrap.min.css` only; the theme uses no Bootstrap JS) | 4.6.2 | MIT |
| `fontawesome/` | `@fortawesome/fontawesome-free` (`css/all.min.css`, `webfonts/*.woff2`, `*.woff`) | 5.15.4 | Icons CC BY 4.0, fonts SIL OFL 1.1, code MIT |
| `raleway/` | `@fontsource/raleway` (latin and latin-ext, weights 300 and 600, woff2) | 5.3.1 | SIL OFL 1.1 |

The only change from the packages: the `sourceMappingURL` comments are
removed from the Bootstrap CSS, since the `.map` files are not shipped.

No jQuery or Bootstrap JS: the mobile menu toggle is `assets/js/kp-nav-toggle.js`.
Plugins that need jQuery (Getwid, for example) load WordPress's own copy.
The `@font-face` rules for Raleway are in `assets/css/kp-fonts.css`.

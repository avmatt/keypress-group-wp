# Spec 06: Mobile action bar

## Goal
Most ad clicks come from phones. Today a mobile visitor has to scroll to the footer to find the phone number. Give them a one-tap way to call or start a project from anywhere on the site.

## Reference
`reference/examples.html` → section 06.

## Layout
- Shown only below 768px wide.
- Fixed to the bottom of the screen, inset 8px from the sides and bottom, plus `env(safe-area-inset-bottom)` for iPhones.
- Rounded card (14px radius), white, 1px border, soft shadow, 6px inner padding.
- Two buttons side by side, roughly 40/60 split:
  - **Call:** light blue tint, phone icon, `href="tel:+18555747687"`
  - **Discuss Your Project:** solid brand blue → the guided form (spec 07) or the Contact page until that exists
- Both buttons at least 44px tall.

## Behavior
- Appears after the visitor scrolls 200px (slides up 200ms); it stays visible after that. No need to hide it on scroll down.
- Hidden on the Contact page, on the guided form page, and while the mobile menu is open.
- Hidden while a text input is focused (the on-screen keyboard would cover it anyway).
- Add `padding-bottom` to `<body>` equal to the bar's height when it's shown, so the footer isn't covered.
- Editable in wp-admin: phone number, button labels, Discuss link, and an on/off switch (ACF options or Customizer).

## Analytics
Push to `dataLayer` on tap:
- `{ event: 'kp_call_click', location: 'mobile_bar' }`
- `{ event: 'kp_cta_click', location: 'mobile_bar' }`

Also make every other `tel:` link on the site push `kp_call_click` with its own `location` (header, footer, content).

## Acceptance criteria
- [ ] On a phone-width screen the bar appears after a little scrolling, on every page except Contact and the form page.
- [ ] Call opens the dialer with the right number; Discuss goes to the right page.
- [ ] Bar never covers the footer content, and respects the iPhone home indicator area.
- [ ] Not visible at 768px and wider.
- [ ] dataLayer events fire (check in GTM Preview).
- [ ] Reduced motion: appears without sliding.

# Spec 07: Guided project form

## Goal
Replace the standard contact form with three quick steps. Easy questions come first and contact details last, which usually means more people finish it. The answers also tell the Keypress team which conversation to prepare for.

## Reference
`reference/examples.html` → section 07 (fully clickable).

## Step 1 of 3: "What can we help with?"
Single choice, shown as large option chips. Required.
- Build new software
- Modernize an existing system
- Connect our systems
- Better reporting
- Not sure yet

## Step 2 of 3: "A little context"
Both optional.
- *What runs things today?* MS Access · .NET / SQL Server · Spreadsheets · Something else
- *When would you like to start?* Right away · Next 3 months · Just exploring
- Optional free-text "Anything else we should know?" (textarea, 2 rows)

## Step 3 of 3: "Where should we reach you?"
- Name (required)
- Company
- Work email (required, validated)
- Phone (optional)
- Button: **Request a call**

## Confirmation
"Thanks, we'll be in touch within one business day." plus "A U.S.-based engineer will reply." No page reload. Move focus to the confirmation heading.

## UI
- Progress bar of three segments at the top.
- Back button from step 2.
- Picking an option in step 1 enables Next (don't auto-advance, so it stays predictable).
- Steps slide in (350ms, 14px from the right). Reduced motion: no slide.
- Inline errors under the field, in plain language: "Add your name and a valid work email so we can reply."

## Back end: decide first
Check `CLAUDE.md` for the form plugin, then:
- **Gravity Forms or WPForms present (preferred):** build it as a multi-page form in the plugin (entries are stored, notifications and integrations work). Use the plugin's page-break and progress bar, and style it to match the reference with theme CSS. Write me click-by-click steps for anything that has to be configured in the plugin UI, and export the form JSON into `forms/` in the theme.
- **Contact Form 7 or nothing:** build the steps in the theme (`template-parts/project-form.php` + `assets/js/kp-project-form.js`) and post to a handler on `admin-post.php` (`kp_project_form`) with nonce, honeypot field and time-to-submit check. Save each entry as a private custom post type `kp_lead` (visible in wp-admin, title = name + company, all fields as meta) and email the notification to an address set in theme options. This handler will be reused by spec 10.

Either way:
- Capture hidden fields: `utm_source`, `utm_medium`, `utm_campaign`, `utm_term`, `utm_content`, `gclid`, landing page URL and referrer. Store UTMs/gclid in `sessionStorage` on first page view so they survive navigating to the form.
- Notification email subject: `New project inquiry: {need} ({company})`.
- No CAPTCHA unless spam becomes a problem (honeypot + timing first).

## Where it lives
- Replaces the form on the Contact page.
- Embeddable on any page: shortcode `[kp_project_form]` (used by the ad landing pages, spec 09).
- Every "Discuss Your Project" button points to the Contact page form (anchor `#start`).

## Analytics
- `{ event: 'kp_form_step', step: 1|2|3 }` when each step is shown
- `{ event: 'generate_lead', form: 'project', need: '…' }` on successful submit. This is the conversion to import into Google Ads.

## Acceptance criteria
- [ ] All three steps work forward and back without losing answers.
- [ ] Validation errors are clear and announced to screen readers (`aria-live`).
- [ ] A submission arrives by email and is stored (plugin entries or `kp_lead`), including UTM/gclid when the visit started with them.
- [ ] Spam honeypot and nonce in place.
- [ ] Works on phone widths; fields are large enough to tap; correct input types (`email`, `tel`).
- [ ] `generate_lead` fires once per successful submission.
- [ ] Works with JS off as a plain single-page form (all fields visible, normal submit).

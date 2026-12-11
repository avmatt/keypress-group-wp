# Spec 10: "Is it time to modernize?" quiz

## Goal
Grab attention and get visitors who aren't ready to talk yet to interact with the site. A 60-second, six-question quiz gives each visitor an instant, personal result and a clear reason to book a free review. Their answers also tell Keypress what the lead needs.

## Reference
`reference/examples.html` → section 10. Take the whole quiz there; it is the approved behavior, copy and scoring.

## Quiz content
Store the questions, answers, points and result copy in one editable config file: `inc/quiz-config.php` returning an array (later this could move to an options page).

| # | Question | Answers (points) | Risk key |
|---|---|---|---|
| 1 | How old is the system at the heart of your business? | Under 5 years (0) · 5 to 10 years (1) · More than 10 years (2) | `age` |
| 2 | What is it built on? | Modern .NET or cloud (0) · Not sure (1) · MS Access, VB6 or older .NET (2) · Spreadsheets and workarounds (2) | `tech` |
| 3 | Does only one person really understand how it works? | It's well documented (0) · A couple of people (1) · Yes, one person (2) | `people` |
| 4 | How often does your team re-type data or work around the system? | Rarely (0) · Weekly (1) · Every day (2) | `manual` |
| 5 | Do your systems share data with each other? | Yes, they are connected (0) · Some of them (1) · No, lots of copy and paste (2) | `integ` |
| 6 | If it stopped working tomorrow, how long could you operate? | Weeks, we have fallbacks (0) · A few days (1) · A few hours at most (2) | `risk` |

**Results** (score out of 12, shown as a 0–100 gauge):
- 0–3 → "Your software is in good shape". A few small improvements could still save time, but there is no urgency. (green)
- 4–7 → "Your software is showing its age". Now is a good time to plan modernization, before small issues become expensive ones. (blue)
- 8–12 → "It is time to modernize". Your answers point to real business risk. A step-by-step plan can reduce it without a risky big-bang rewrite. (red)

**Risk flags:** show up to three, highest points first; "high" styling when points = 2. Copy for each key is in the reference (`FLAG` object).

## Screens
1. **Intro:** "60-second quiz" · "Is your business software holding you back?" · one-line description · **Start the quiz**.
2. **Question:** "Question N of 6", six-segment progress bar, Back link, answers as full-width buttons with A/B/C/D key hints. Clicking an answer highlights it and moves on after 260ms. Keys A–D answer when the quiz is on screen and focus isn't in a text field. Each question slides in (350ms).
3. **Result:** animated gauge (1.1s) with the score counting up, verdict, summary, risk flags, then:
   - **Book a free review** → booking link from `CLAUDE.md` (opens in the same tab), passing the score and need where the booking tool supports prefill.
   - **Email me this result:** email field + Send.
   - **Start over.**

Reduced motion: no slides, gauge and score jump straight to their final value.

## Back end
- Reuse the lead handling from spec 07 (plugin form via its API, or the `kp_lead` post type + `admin-post.php` handler). Store: answers, score, verdict, email, UTMs/gclid, page URL. Lead source = "Quiz".
- **Email me this result:** sends the visitor an HTML email with their verdict, flags and the booking link (`wp_mail`, from the site's address), and notifies Keypress: `Quiz lead: {verdict} ({email})`.
- Anonymous completions (no email) are counted for reporting: increment a simple counter option per verdict. No personal data stored.
- Nonce, honeypot and rate-limit (max 5 submissions per IP per hour via transients).

## Where it shows up
Build as a shortcode `[kp_modernization_quiz]` (and a block pattern that wraps it) so it can be placed anywhere. Then add these entry points:

1. **Dedicated page** `/modernization-quiz/` with the quiz above the fold.
2. **Home hero:** a text link next to the main button, "Take the 60-second quiz →".
3. **End of every article** (`the_content` filter on single `article` posts): a tinted card, "Still running on Access or an older .NET app?" + "See if it's time to modernize →".
4. **Slide-in on articles and service pages:** a small card in the bottom-right (bottom on mobile, above the action bar from spec 06) after the visitor has scrolled 50% of the page **or** spent 30 seconds there, whichever comes first. It asks question 1 right there ("Quick question: How old is your core system?" with three chips). Answering opens the full quiz in a modal **at question 2** with that answer kept. Close button; once dismissed, it doesn't reappear for 7 days (`localStorage`, wrapped in try/catch). Never on Contact, the quiz page or ad landing pages. At most once per session.
5. **Ad landing page** for legacy modernization (spec 09): the quiz as an optional section above the form.

The modal: focus trapped inside, Esc closes, focus returns to what opened it, page scroll locked while open.

## Analytics
- `kp_quiz_start` with `{ entry: 'page'|'hero'|'article'|'slidein'|'lp' }`
- `kp_quiz_answer` with `{ q: 1..6 }`
- `kp_quiz_complete` with `{ score, verdict }`
- `kp_quiz_book_click`
- `generate_lead` with `{ form: 'quiz' }` when an email is submitted

## Acceptance criteria
- [ ] The quiz plays exactly like the reference: questions, scoring, verdicts and flags match the tables above.
- [ ] Back works and keeps answers; keyboard A–D works; fully usable with keyboard and screen reader (`aria-live` announces each new question and the result).
- [ ] Email result: visitor gets a readable email, Keypress gets a notification, the lead is stored with UTMs.
- [ ] Slide-in appears at 50% scroll or 30s, carries its answer into the modal at question 2, and respects dismissal for 7 days.
- [ ] All five entry points in place.
- [ ] Analytics events visible in GTM Preview.
- [ ] Reduced motion and no-JS handled (no-JS: the shortcode shows a short message and a link to the Contact page).
- [ ] Quiz JS is only loaded on pages that use it (enqueue when the shortcode or slide-in renders).

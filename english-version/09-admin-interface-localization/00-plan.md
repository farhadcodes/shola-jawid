# 09 — Admin Interface Localization (full dashboard language switch)

Farhad's ask, 2026-12-19: today the admin-bar "زبان پیشخان" toggle only changes a
handful of things (which language a new post defaults to, the Topics checklist).
Everything else in wp-admin — menus, buttons, field labels, direction — stays
Persian/RTL no matter what. He wants one switch that changes **everything**: flip
to English and the whole dashboard becomes English and left-to-right, for as long
as you're working in it; flip back to Persian and it all reverts, direction
included. See STATUS.md in this folder for the live checklist as this is built.

## Two things that stay separate (unchanged from today)

- **Admin UI language** — which language *you* see your own dashboard in. A
  personal preference. Never publishes anything, never changes what a visitor
  sees.
- **Content language** — the زبان field on each post/issue/document/etc. (sidebar,
  top of the Document panel — see `english-version/09-admin-interface-localization`'s
  sibling work in `03-content-architecture/`). Decides whether that specific piece
  of content is Persian or English on the public site.

This plan only touches the first one. The second one already defaults to match
the first (an editor working in English gets new content pre-set to English) and
already keeps Persian/English content fully separate on the public site — nothing
in this plan changes that; Phase 5 below just re-verifies it still holds once
Phase 1-4 land.

## Why this is buildable cleanly, not a big rewrite

WordPress already has exactly this feature built in, core-side: each user has
their own `locale` setting (normally set on their own Profile screen), and the
moment a logged-in user's locale differs from the site's default, wp-admin
automatically re-renders in that language **and flips text direction** — menus,
buttons, every core label, with zero custom code, because `en_US` is WordPress's
own native/source language (no translation file to install or download for core
itself). Confirmed on this install: the admin-bar toggle is presently a bespoke
stand-in for this — a custom `shcore_admin_language` user-meta flag, read by six
call sites in `shola-core`, that most of wp-admin never looks at. Swapping it to
drive WordPress's *real* per-user `locale` field, instead of reinventing the
feature, means:

- Every WordPress-core label (Posts, Publish, Add New, Draft, screen options...)
  is already professionally translated into both Persian and English — free,
  nothing to build.
- This project's own `shola-core`/`shola-jawid` text domains already load via
  `load_plugin_textdomain()` / `load_theme_textdomain()`, which already resolve
  against whichever locale is active — so once the admin-only strings (metabox
  titles, settings-page text, taxonomy labels, etc.) have real English
  translations added to the *existing* `shola-core-en_US.mo` /
  `shola-jawid/languages/en_US.mo` files, they appear automatically. No new
  loading mechanism needed.
- Direction (RTL/LTR) for wp-admin chrome flips automatically with locale — this
  project doesn't own that part at all.

The real work is: (a) swap the mechanism so the toggle sets the real `locale`
field instead of the custom one, (b) translate the admin-only strings that were
deliberately left out of the original English rollout (front-end-reaching
strings were already translated), (c) check this project's own admin-side CSS/JS
for anything that assumes RTL instead of using logical properties, and (d)
verify every screen, both directions, before calling it done.

## Phases

### Phase 1 — Swap the mechanism (foundation)
1. Change `Language::get_admin_language()` to read the real WordPress `locale`
   user field (`get_user_locale()`/`get_user_meta($id, 'locale', true)`) instead
   of the custom `shcore_admin_language` meta key. Keep the function's own
   signature/return values (`'fa'`/`'en'`) unchanged, so none of the 6 existing
   call sites need to change.
2. Change `handle_admin_language_switch()` (the admin-bar link handler) to write
   the real `locale` field (`'en_US'` or `''`/site default) instead of the custom
   key.
3. One-time migration: for any user who already has a `shcore_admin_language`
   value saved, carry it over to the real `locale` field once, so nobody's
   current preference silently resets.
4. Verify live: toggling the admin-bar switcher now actually changes
   `get_user_locale()`, wp-admin's chrome (menu, buttons) renders in the chosen
   language, and direction flips (RTL ↔ LTR) — confirm this is automatic, as
   expected, with no custom code.
5. Verify the public, logged-out site is completely unaffected either way (admin
   locale is a per-user, admin-only setting — confirm it never touches
   `get_locale()`/`is_rtl()` on the front end).

### Phase 2 — Translate the remaining admin-only strings
1. Inventory every admin-facing string in `shola-core` and `shola-jawid` that
   is NOT already in the existing English translation files — metabox titles
   and field labels (زبان, نسخهٔ ترجمه, اطلاعات شماره, etc.), taxonomy/post-type
   labels as they appear in the wp-admin menu and list screens, settings-page
   text (Settings → نسخهٔ انگلیسی سایت and any others), column headers, admin
   notices, help text.
2. Translate each one.
3. Add them to the existing `wp-content/plugins/shola-core/languages/shola-core-en_US.mo`
   and `wp-content/themes/shola-jawid/languages/en_US.mo` — extending the same
   files already in place, not creating a new mechanism.

### Phase 3 — Direction check on this project's own admin additions
1. Audit any CSS/JS this project has added specifically for wp-admin screens
   (metabox styling, the settings pages, `admin/js/primary-topic.js` and
   similar) for hardcoded left/right instead of logical properties — same rule
   CLAUDE.md already requires everywhere else, just confirming the admin side
   wasn't missed.
2. Fix anything found.

### Phase 4 — Full per-screen verification, both directions
For every content type (post, issue, document, party_publication,
party_document, leaflet, editors_pick, announcement, page) and every settings/
taxonomy screen: confirm fully English + LTR in English mode, fully Persian +
RTL in Persian mode, nothing left mixed. This is the direct fix for what Farhad
flagged — checked screen by screen, not assumed.

### Phase 5 — Re-verify the content-language workflow still holds
Confirm, end to end, that switching the admin-bar toggle and creating new
content still correctly defaults that content's own زبان field to match, and
that publishing still only surfaces that content on its own language's side of
the public site (Persian content never appears under `/en/`, English content
never appears on the Persian homepage/listings). This behavior already exists;
this phase is a verification pass, not new work, to make sure Phases 1-4 didn't
disturb it.

### Phase 6 — Docs and cleanup
1. Update `docs/ADMIN-GUIDE-CONTENT-WORKFLOW.md` to describe the corrected,
   full-dashboard-switches model (replacing its current description of the
   narrower behavior).
2. `docs/CHANGELOG.md` entry.
3. Mark this plan's STATUS.md complete.

## Out of scope for this plan

- Translating *content* (posts, pages) — unrelated, editorial work, already
  covered by the existing per-post زبان workflow.
- Any change to the public-facing site's language handling — untouched by this
  plan entirely.
- Third-party plugin admin screens (Contact Form 7, Wordfence, Persian Calendar,
  FileBird, LiteSpeed Cache) — most mainstream plugins already ship their own
  English/Persian translations and will follow the same real `locale` switch
  automatically; any gaps found there are that plugin's own translation
  completeness, not something this project can or should patch.

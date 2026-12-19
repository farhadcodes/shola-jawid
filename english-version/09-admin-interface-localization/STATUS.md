# Status — Admin Interface Localization

Plan: [00-plan.md](00-plan.md). Update this table as each step lands — don't mark
Done until it's been verified live, not just coded.

| Phase | Step | Status | Notes |
|---|---|---|---|
| 1 | Swap `get_admin_language()` to read the real WP `locale` field | Done | commit `d3fca4c` |
| 1 | Swap `handle_admin_language_switch()` to write the real `locale` field | Done | commit `d3fca4c` |
| 1 | One-time migration of existing `shcore_admin_language` values | Done | tested: carries 'en' over, retires old key, no-op on 2nd run |
| 1 | Verify live: chrome + direction flip automatically | Done | English: dir="", lang="en-US", core menu (Dashboard/Posts/Add Post/...) in English. Persian: dir="rtl", lang="fa-IR", rtl body class |
| 1 | Verify front end is unaffected either way | Done | public `get_locale()`/`is_rtl()` stayed fa_IR/true regardless of admin's own locale |
| 2 | Inventory admin-only strings not yet translated | Done | token-based extractor found 334 untranslated `shola-core` strings, 8 `shola-jawid` strings |
| 2 | Translate inventoried strings | Done | all 334 + 8 translated, verified exact key match + placeholder (%s/%d) consistency against the inventory before compiling |
| 2 | Add translations to `shola-core-en_US.mo` / theme `en_US.mo` | Done | merged with the 10/188 pre-existing entries (344/196 total); also wrote real `.po` source files for both domains for the first time. **Found and fixed a real bug along the way**: `load_translation_files()` never ran in wp-admin at all (explicit `is_admin()` early-return) -- no translation would ever have shown up in admin regardless of how many strings were added. Fixed in `class-language.php`; verified live both directions (English admin: every CPT/taxonomy menu label + sidebar box now English; Persian admin + front end: unaffected). Commit pending. |
| 3 | Audit admin-only CSS/JS for hardcoded left/right | Done | checked every admin CSS/JS file: `shola-core/admin/css/{meta-boxes,video-guide}.css`, `shola-core/admin/js/*.js` (4 files), `shola-jawid/assets/css/login.css`, `shola-jawid/assets/js/admin-{jalali-months,quickedit-jalali}.js`, plus every inline `<style>`/`style=""`/`wp_add_inline_style()` in admin-rendering PHP. All already use logical properties (`padding-inline`, `margin-block`, `inset-inline-end`, etc.) or direction-agnostic layout (flex/grid/native table bidi) |
| 3 | Fix anything found | Done | nothing needed fixing — one explicit non-issue noted: `login.css`'s RTL-only grid-column comments are correct as-is, since wp-login.php renders pre-authentication, before any per-user locale (Phase 1) is known, so it can't and shouldn't flip with the admin-language switch |
| 4 | Verify: post | Done | metabox-level fields all English; found + fixed primary-topic.js sidebar panel (wp.i18n pipeline, separate from Phase 2's PHP `.mo` files -- `wp_set_script_translations()` was never called) |
| 4 | Verify: issue | Done | "Issue Information" panel clean; found + fixed a real Phase-2 regression on the Publications picker (see Notes column of the row below) |
| 4 | Verify: document | Done | "Document Information" panel clean, no issues |
| 4 | Verify: party_publication | Done | "Work Information" panel clean, no issues |
| 4 | Verify: party_document | Done | "Document Information" panel clean; found + fixed "Most Used" tab + "Parent Category" dropdown on the classic checklist still showing Persian term names (two core paths the Phase-2 walker/REST fixes don't cover) |
| 4 | Verify: leaflet | Done | "Language & Translation Version" panel clean, no issues |
| 4 | Verify: editors_pick | Done | "Pick Categories" (REST-based) + language panel clean, no issues |
| 4 | Verify: announcement | Done | no Topics/Categories box by design (matches "announcements show no thumbnail/topics" rule); everything else clean |
| 4 | Verify: page | Done | including the custom "Page Title in English (Optional)" field, clean |
| 4 | Verify: taxonomy/settings screens | Done | found + fixed 3 more term-name rendering paths (`the_category` for "Most Used"/link-checklist, `list_cats` for the "+ Add Category" parent dropdown, `term_name` for the main term-list table itself -- this last one is the screen an editor actually spends time on); checked every managed taxonomy (topic, publication, party_document_category) + all 6 shola-core settings pages (English Version, Contact Form Topics, UI Text, Page Loading, Secure Login, Social Media, Video Guide), all fully English in English mode, fully Persian in Persian mode |
| 4 | Fix the Phase-2 regression on the Issue/Publication picker | Done | `use_admin_language_checklist_walker()` was unconditionally overwriting `Term_Radio_Walker` (single-select radio UI, built 2026-09-04 specifically so an issue can't belong to >1 publication) with the checklist's checkbox walker, for every managed taxonomy including `publication` -- silently re-enabled multi-select. Fixed: only sets a walker when none is already set; `Term_Radio_Walker` now does its own English-label swap directly. Verified both languages: radio (not checkbox) role AND correct-language label, together, in each. |
| 5 | Re-verify new-content language defaults correctly from toggle | Done | found + fixed a real bug: `register_post_meta()`'s `'default' => 'fa'` on all 9 content types made `get_post_meta()` return `'fa'` for a brand-new post even before any meta row existed (WordPress's `default_post_metadata` filter), so `render_language_field()`'s own "default to the admin's current language" fallback never ran. Removed the schema default (no post needs it -- every real post already has a saved value from the earlier backfill). Verified both directions: new leaflet in English admin mode now defaults to English; new post in Persian admin mode still defaults to Persian |
| 5 | Re-verify Persian/English content stays fully separate on public site | Done | Persian homepage shows only Persian content (no English demo items); `/en/` homepage shows only English content; `/en/topics/world/` archive correctly lists only the English demo article. **Noted, not fixed (pre-existing, out of this plan's scope per its own "Out of scope" section):** the English demo article's own in-page link omits the `/en/` prefix -- WordPress's `redirect_canonical` already corrects this to the right URL on click, so separation itself is intact, just an extra redirect hop. Flagged to Farhad, not changed. |
| 6 | Update `docs/ADMIN-GUIDE-CONTENT-WORKFLOW.md` | Done | §1 rewritten to describe the real full-dashboard switch (menus, buttons, direction) instead of the old "convenience default only" description; §3 step 3 corrected to say the زبان field is its own top-of-sidebar box on every content type (an earlier-session change this doc hadn't caught up to); added a "common mistakes" entry distinguishing the admin-bar switch (personal, dashboard-only) from a post's own زبان field, now that the switch does enough that the two are easier to confuse |
| 6 | `docs/CHANGELOG.md` entry | Done | |
| 6 | Mark this plan complete | Done | all 6 phases verified live; plan complete 2026-12-19 |

**Status values:** Not started · In progress · Done · Blocked (note why in Notes).

**This plan is complete.** All 6 phases landed and were verified live, both admin
languages, both directions. See `docs/CHANGELOG.md` for the full history of what was
found and fixed along the way.

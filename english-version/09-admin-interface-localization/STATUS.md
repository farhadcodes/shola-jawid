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
| 4 | Verify: post | Not started | |
| 4 | Verify: issue | Not started | |
| 4 | Verify: document | Not started | |
| 4 | Verify: party_publication | Not started | |
| 4 | Verify: party_document | Not started | |
| 4 | Verify: leaflet | Not started | |
| 4 | Verify: editors_pick | Not started | |
| 4 | Verify: announcement | Not started | |
| 4 | Verify: page | Not started | |
| 4 | Verify: taxonomy/settings screens | Not started | |
| 5 | Re-verify new-content language defaults correctly from toggle | Not started | |
| 5 | Re-verify Persian/English content stays fully separate on public site | Not started | |
| 6 | Update `docs/ADMIN-GUIDE-CONTENT-WORKFLOW.md` | Not started | |
| 6 | `docs/CHANGELOG.md` entry | Not started | |
| 6 | Mark this plan complete | Not started | |

**Status values:** Not started · In progress · Done · Blocked (note why in Notes).

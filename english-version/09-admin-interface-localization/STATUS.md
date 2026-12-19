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
| 2 | Inventory admin-only strings not yet translated | Not started | |
| 2 | Translate inventoried strings | Not started | |
| 2 | Add translations to `shola-core-en_US.mo` / theme `en_US.mo` | Not started | |
| 3 | Audit admin-only CSS/JS for hardcoded left/right | Not started | |
| 3 | Fix anything found | Not started | |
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

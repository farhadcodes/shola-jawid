# Status — Per-Category Language Visibility

Plan: [00-plan.md](00-plan.md). Update this table as each step lands — don't mark
Done until it's been verified live, not just coded.

| Phase | Step | Status | Notes |
|---|---|---|---|
| 1 | Register `shcore_term_visibility` term-meta on all 6 managed taxonomies | Done | `register_term_visibility_meta()` in `class-category-manager.php`, looped over `self::MANAGED`. |
| 1 | Add "نمایش در" select field to Add/Edit term screens | Done | Three options: هر دو زبان (default) / فقط فارسی / فقط انگلیسی. |
| 1 | Save handler on `created_{tax}`/`edited_{tax}` | Done | `save_term_visibility()`, sanitized to `''`/`fa`/`en` only. |
| 1 | Verify live: save + reload, existing terms unaffected | Done | Tested on `topic` term 45 (علم و هنر / Science and Art): saved `en`, reloaded, confirmed persisted; confirmed term-meta empty (default) before the test. |
| 2 | `Category_Manager::term_matches_language()` helper | Done | Single source of truth, used by the filter below and by Phase 3's redirects. |
| 2 | `get_terms` filter (front-end only) | Done | `filter_hidden_terms_from_public_listing()`, gated on `is_admin()`/`REST_REQUEST`. |
| 2 | Fix in `shola_get_ordered_term_slugs_from_menu()` | Done | Uses `get_term()`, not `get_terms()` — needed its own check, added directly in the loop. |
| 2 | Verify live: hidden topic disappears from All Topics/footer/dropdown in that language only, still visible in wp-admin | Done | Set term 45 to `en`-only: vanished from `/topics/` (Persian), appeared correctly on `/en/topics/`; wp-admin term list/edit screen unaffected throughout (filter never applies there). |
| 3 | Redirect on direct archive access in all 4 `taxonomy-*.php` templates | Done | topic, publication, collection, party_document_category — all check before `get_header()`, 301 to that language's homepage. |
| 3 | Verify live: hidden term's `/en/` archive redirects; Persian archive unaffected | Done | `/topics/science-and-art/` (Persian, hidden) redirected to Persian homepage; `/en/topics/science-and-art/` rendered normally with full breadcrumb/nav. |
| 4 | Verify sitemap already respects it (no new code expected) | Done | Confirmed live: `wp-sitemap-taxonomies-topic-1.xml` excluded `science-and-art` while term was `en`-only — Phase 2's filter already covers it, no new code needed. |
| 5 | Update `docs/ADMIN-GUIDE-CONTENT-WORKFLOW.md` | Done | New "نمایش در" section added. |
| 5 | `docs/CHANGELOG.md` entry | Done | |
| 5 | Mark this plan complete | Done | Test term reset to default (`''`) after verification — no leftover test state. |

**Status values:** Not started · In progress · Done · Blocked (note why in Notes).

**Plan complete — 2026-12-19.**

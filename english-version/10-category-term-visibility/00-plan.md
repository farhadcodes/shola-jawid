# 10 — Per-Category Language Visibility

Farhad's ask, 2026-12-19: not every category/topic will have content in both
languages, and he wants the ability to hide a specific category from one
language's public site entirely, on any of the six managed taxonomies
(موضوعات/topic, مجموعه‌ها/collection, دسته‌های اسناد حزب/party_document_category,
گزارش/report, نشریات/publication, گزیده‌های سردبیر/editors_pick_category) — not
just topic. Decided *not* to leave this as a one-off topic-only fix.

## What this does NOT change

- **Categories are still one shared list**, per `taxonomy-translation.md` —
  this plan does not introduce parallel per-language taxonomies. A category
  still has exactly one Persian name, with an optional English label stored
  as term-meta, same as today.
- **This is a visibility switch, not a delete.** A hidden-for-English category
  still exists, still has its English-name field, and still shows normally to
  anyone logged into wp-admin — it's just not shown to a public visitor
  reading in that language.
- Editors in wp-admin (classic term screens, the block-editor's own
  category/topic picker, Quick Edit, the term list table, dropdowns) keep
  seeing **every** term regardless of this setting — the restriction is
  public-site-only. A term hidden from English can still, technically, be
  assigned to an English post; its archive link just won't resolve for an
  English visitor (see Phase 3). This is an accepted, documented limitation,
  not a bug to chase down — see "Out of scope" below.

## The model

One new term-meta field per term: `shcore_term_visibility`, one of three
values:

| Value | Meaning |
|---|---|
| `''` (empty, default) | Visible on both languages — today's behavior, unchanged for every existing term. |
| `fa` | Visible only on the Persian site. |
| `en` | Visible only on the English site. |

A simple `<select>`, not two independent checkboxes — deliberately, so
"hidden from both languages" (a nonsensical, orphaned state) can't be
selected by accident.

## Phases

### Phase 1 — Data model + admin UI
1. Register `shcore_term_visibility` on all six `Category_Manager::MANAGED`
   taxonomies, alongside the existing `shcore_term_name_en`/`shcore_term_slug_en`
   fields — same `register_term_meta()` pattern, sanitized to one of the three
   allowed values only.
2. Add a `<select>` field ("نمایش در" / "Show in") to both the "Add New Term"
   and "Edit Term" screens, right next to the English name/slug fields —
   options: "هر دو زبان" (default), "فقط فارسی", "فقط انگلیسی".
3. Save on the same `created_{taxonomy}`/`edited_{taxonomy}` hooks already
   used for the English name/slug fields.
4. Verify live: set a topic's visibility, confirm it saves and reloads
   correctly, confirm every other term's field still reads as the default
   (both languages) with no migration step needed.

### Phase 2 — Public-site enforcement (listings)
1. One shared helper, `Category_Manager::term_matches_language( $term, $lang )`.
2. Hook WordPress core's own `get_terms` filter, gated to front-end requests
   only (`! is_admin()` and not a REST request — admin screens and the
   block-editor's own term picker must keep showing every term, per "What
   this does NOT change" above), to strip out any managed-taxonomy term
   whose visibility excludes the current page's language
   (`Language::current()`). This one filter is the single enforcement point
   for every `get_terms()`-based listing already in the theme (front-page.php's
   publication terms, taxonomy-publication.php's دوره sub-terms,
   page-party-documents.php / taxonomy-party_document_category.php's
   category tiles, `shola_get_collection_terms()`-style helpers in
   `inc/template-tags.php`) — no template needs individual changes.
3. `shola_get_ordered_term_slugs_from_menu()` (the shared helper behind
   `shola_get_topic_slugs_ordered()` / `shola_get_publication_slugs_ordered()`
   — drives the "All Topics" page, footer, and dropdown menus) resolves
   terms via `get_term()`, not `get_terms()`, so it needs its own, matching
   check added directly inside it.
4. Verify live: hide a topic from English, confirm it disappears from the
   English "All Topics" page, the footer, and the dropdown menu, while still
   appearing normally on the Persian side and in wp-admin's own term list.

### Phase 3 — Public-site enforcement (direct access to the term's own archive)
1. Each of the four `taxonomy-*.php` templates (topic, publication,
   collection, party_document_category) checks the queried term's visibility
   against `Language::current()` right after resolving it; if the current
   language is excluded, redirect (301) to that language's homepage — same
   pattern already used for other hidden-content cases (e.g. the whole-site
   English hide switch), not a 404.
2. Verify live: hit a hidden-for-English term's `/en/...` archive URL
   directly — confirm it redirects to `/en/` instead of rendering the
   archive; confirm the same term's Persian archive still renders normally.

### Phase 4 — Sitemap
No new code expected: `wp-sitemap.xml`'s taxonomy provider calls `get_terms()`
internally, on the front end, so Phase 2's filter already covers it. Verify
this holds rather than assume it — confirm a hidden-for-English term's URL
does not appear in the sitemap while the page is requested in English
context, and does still appear in the Persian one.

### Phase 5 — Docs
1. Add a short section to `docs/ADMIN-GUIDE-CONTENT-WORKFLOW.md` explaining
   the "نمایش در" field — this is a category-level setting, separate from
   anything to do with publishing a specific article.
2. `docs/CHANGELOG.md` entry.
3. Mark this plan's STATUS.md complete.

## Out of scope for this plan

- Restricting which terms an editor can *select* for a post based on that
  post's own language (e.g. hiding an English-only term from a Persian
  post's category checklist). Explicitly left out, per "What this does NOT
  change" above — adds real complexity (what happens to a hidden term
  already assigned to the wrong-language content?) for a case Farhad didn't
  ask for. Revisit only if it turns out to cause real confusion in practice.
- Any change to the shared-term architecture itself (`taxonomy-translation.md`)
  — this plan only adds a visibility flag on top of it.

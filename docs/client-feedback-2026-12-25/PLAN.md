# Client feedback, 25 December 2026: plan and status

- **Source:** `07_Revision/07__Processing - Comments - December 25.pdf`
- **Plan written:** 2026-12-29. EN-5 added the same day at Farhad's request.
- **State:** approved by Farhad on 2026-12-29, all recommendations included. Done on the local site; not on the live site until the package is uploaded.

**Status values:** Not started · In progress · Done · Blocked (say why in Notes).
Mark an item Done only after checking it in the browser in both languages, not when the code is written.

## Status

| # | Client's request | Where the fix is | Status | Notes |
|---|---|---|---|---|
| EN-1 | Editing an announcement's date doesn't work properly | Code (cause not confirmed) | Done | The calendar was missing from the date panel when the dashboard is in Persian, in every content type. Now shown. The list's date column also printed words instead of dates; fixed |
| EN-2 | "All Announcements" opens the Persian page | Code | Done | All "see all" links and breadcrumbs follow the page language. The menu's search link, a 404 in both languages, is fixed too |
| EN-3 | Report (گزارش) is missing in English | Code + content | Done | Menu link added in both languages. The English one, and the homepage section, appear with the first English report |
| EN-4 | Some names are still Persian in English | Live data + code | Done | Empty English names are filled in once, on the first dashboard visit after upload. Persian text also removed from titles and descriptions |
| EN-5 | *(Added by Farhad)* All homepage header templates in English, with English content | Code + content | Done | All seven templates checked in English. Each language has its own active choice |
| FA-1 | Large homepage image: bottom is cut off | Code | Done | Cause: the photo box was taller than its card, so the bottom was always hidden. Fixed; top/center/bottom choice added per article |
| FA-2 | "All Leaflets" opens a 404 | Live data + code | Done | The page was missing on live. It is recreated on the first dashboard visit after upload. Page 2 of leaflets, also a 404, works |
| FA-3 | Remove the description under every topic name | Code | Done | Removed in both languages. The texts stay saved in the dashboard |
| FA-4 | *(blank in the PDF)* | None | n/a | Numbering slip |
| FA-5 | Remove the description under the Publications title | Code | Done | Removed in both languages. Per-publication descriptions stay in Persian |
| FA-6 | Replace the footer text under the flag | Code + live data | Done | New text in place, separate English field added. English text still needs the client's approval |
| R-1 | Full check in both languages, desktop and mobile | None | Done | 26 pages compared before and after; browser check of the changed pages. Header templates also on mobile |
| R-2 | CHANGELOG, version bump, commit and push | Repo | Done | Theme 1.52.0, plugin 1.26.0 |
| R-3 | Upload package and live-site checklist | Delivery | Done | Package ready. Live checks remain after upload |

## Details

### EN-1. Announcement date editing
- **Found:** the Persian Calendar plugin and our date scripts switch off when the dashboard is in English, so WordPress's own Gregorian date fields should appear. The code doesn't show what fails.
- **Do:** reproduce with the dashboard in English, in both the full editor and Quick Edit. Fix what is found.
- **Check:** a changed date saves, reloads and shows correctly on the site, and Persian date editing still works.

### EN-2. "All Announcements" link
- **Found:** `template-parts/cards/announcement-spotlight.php:91` always links to `/announcements/`. The same mistake affects the other homepage "see all" links (articles, leaflets, reports, translations, party publications, library, party documents, editor's picks) and several breadcrumbs.
- **Do:** make all of these links follow the page's language.
- **Check:** every "see all" link and breadcrumb on an English page stays under `/en/`.

### EN-3. Report in English
- **Found:** `/en/reports/` works, but its browser title is still «گزارش». The homepage Reports section stays hidden until an English report is published, and no menu links to Reports.
- **Do:** check that Report can be selected when editing an English article, fix the title, and apply decision 1.
- **Check:** a test English report appears on the English homepage and on `/en/reports/`. Remove the test afterwards.

### EN-4. Persian names in English
- **Found on the live site:** these still show in Persian: Shola Jawid, A World to Win, and the topics World, Afghanistan, Labor, Women, Politics, Economy, Science and Art, International Communist Movement and Afghanistan Left Movement. They are correct locally because the English names were filled in here and never entered on live. The copyright line also shows the Persian party name, and the Topics page's browser title is Persian.
- **Do:** add a one-time step that fills in **empty** English names only and never overwrites a name someone entered. Fix the copyright line and page titles in code.
- **Check:** no Persian interface text or category names left on the main English pages.

### EN-5. Homepage header templates in English
- **Goal:** all seven homepage header templates work in English with the same design as in Persian, mirrored left to right, using only English content: `single`, `lead_rail`, `overlay`, `rail_full`, `filmstrip`, `minimal_cover`, `feature_card`.
- **Found:**
  - The templates are already shared by both languages, but one active choice controls both. Live currently uses `feature_card` in Persian, while English shows the plain `single` template.
  - Five templates (`lead_rail`, `overlay`, `rail_full`, `minimal_cover`, `feature_card`) need an issue of the selected publication in the page's language. The selected publication locally is Shola Jawid, and the only English issue is a sample for A World to Win. No match is found, so English falls back to `single`.
  - `filmstrip` falls back the same way when there is no second English article.
- **Do:**
  1. Give each language its own active header, chosen in the dashboard under «هدر صفحهٔ اصلی». Until an English one is chosen, English uses the same template as Persian.
  2. Take the headline article, publication card and article strip from English content only. If the selected publication has no English issue, use the newest English issue of any publication (decision 5).
  3. Check labels, buttons, dates, numbers and links in every template, and correct any left-to-right layout problems.
  4. Reuse the existing templates instead of copying the code, so later design changes reach both languages.
- **Check:** all seven templates on `/en/` on desktop, tablet and phone, next to the Persian version. Changing one language's header must not change the other's, and the Persian homepage must look the same as before.

### FA-1. Homepage image
- **Found:** the image is cropped twice. WordPress first cuts it to 1920 x 1080 around its center (`shola_hero_wide`), then the header box crops it again with `object-fit: cover`. The amount depends on the template: `single` fills the screen height, while `feature_card` is a shorter box.
- **Link to EN-5:** English falls back to `single`, so EN-5 changes how the English image is cropped. The client listed this under the Persian site, though, where `feature_card` is already active. EN-5 alone would therefore not fix his complaint.
- **Do:** apply decision 2 to all seven templates in both languages.
- **Check:** wide, square and tall images in every template on desktop, tablet and phone. The title stays readable.

### FA-2. "All Leaflets" 404
- **Found, two separate problems:**
  1. On live, `/leaflets/` itself returns 404. It works locally, where a "leaflets" page exists. The likely cause is that this page is missing or unpublished on live.
  2. `/leaflets/page/2/` returns 404 locally too, although there are too few local leaflets to need a second page. Other sections have a pagination rule that leaflets lack, so older leaflets would probably fail once there are more than 12.
- **Do:** create the page automatically if it is missing, and add the pagination rule.
- **Check:** with more than 12 test leaflets, both pages open in both languages. Remove the test leaflets afterwards.

### FA-3. Topic descriptions
- **Found:** `taxonomy-topic.php:98` prints the topic's description.
- **Do:** stop showing it. The text stays saved in the dashboard, so this is reversible.
- **Check:** every topic page, with no leftover gap under the title.

### FA-5. Publications description
- **Found:** this sentence is fixed in `page-publications.php:48`.
- **Do:** remove it. The separate descriptions beside each publication stay, because the client didn't mention them.
- **Check:** the Publications page, with no leftover gap under the title.

### FA-6. Footer text
- **Found:** the text is edited in **Appearance → Customize → Site Identity → «توضیح پانویس»**. It has one value shared by both languages.
- **Do:** set the new Persian text as the default and add a separate English field. If a custom text is already saved on live, it must be replaced there by hand.
- **New Persian text** (spelling and spacing corrected, see decision 4):

  > حزب کمونیست (مائوئیست) افغانستان، حزب سیاسی پرولتاریا و پیشاهنگ پرولتاریا در کشور است. مارکسیسم-لنینیسم-مائوئیسم اساس ایدئولوژیک برنامه سیاسی و مشی استراتژیک مبارزاتی حزب را می‌سازد. برنامه حداقل و حداکثر حزب، انقلاب دموکراتیک نوین و سوسیالیستی و پیشروی به سوی ایجاد جامعه کمونیستی جهانی است.

- **Draft English text** (needs the client's approval):

  > The Communist (Maoist) Party of Afghanistan is the political party of the proletariat and its vanguard in the country. Marxism-Leninism-Maoism is the ideological basis of the Party's political program and strategic line of struggle. The Party's minimum and maximum program is the New Democratic and socialist revolution and the advance toward a worldwide communist society.

## Decisions for Farhad

"Approved" accepts every recommendation.

| # | Question | Recommendation |
|---|---|---|
| 1 | Should Reports get a menu link? Neither language has one now. | Yes, in both languages. The English link appears once an English report exists. |
| 2 | How should the homepage image be fixed? Showing every image whole would leave empty bands or change the header's height. | Keep the current designs and add a per-article choice of which part stays visible: top, center or bottom. Some cropping remains. |
| 3 | Remove the topic and Publications descriptions in English too? | Yes, so both versions match. |
| 4 | Use the corrected spelling («مائوئیسم», «ایدئولوژیک») in the footer text? | Yes, and tell the client. |
| 5 | What should the English header show when the selected publication has no English issue? | The newest English issue of any publication. If there is no English issue at all, use the plain template, never a Persian issue. |
| 6 | Should English have its own header choice, or always copy the Persian one? | Its own choice, starting with the same template as Persian. |

## Order of work

1. Links and missing pages: EN-2, FA-2
2. English names and Reports: EN-4, EN-3
3. Announcement date: EN-1
4. Text changes: FA-3, FA-5, FA-6
5. Homepage header: EN-5, then FA-1
6. Checks and delivery: R-1, R-2, R-3

Work happens on the local site, on its own branch. Nothing reaches the live site until Farhad uploads it.

## Also noticed, not requested

- The live English homepage is open to the public and still shows `[نمونه]` sample entries. Replace or delete them, or hide the English version until its content is ready.

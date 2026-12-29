# Final review before handover: test plan

- **Prepared:** 2026-12-29
- **State:** tested on the local site on 2026-12-29. Section W follows the upload.
- **Versions:** started on theme 1.52.0 and plugin 1.26.0; fixes are in theme 1.53.2 and plugin 1.27.1
- **Total checks:** 304

## The rule that decides every test

**Each language is its own complete site.**

1. Persian content appears only on the Persian site, English content only on the English site: pages, lists, search, "most viewed", related items, feeds and the sitemap.
2. No English text on a Persian page and no Persian text on an English page. This includes text people don't see at first: browser tab titles, image descriptions, form messages, error pages and what Google and Facebook show.
3. Whatever a type, field or category can do in Persian, it can do in English.
4. A section with no English content stays hidden in English until its first item is published. This is the rule the client confirmed.

**Allowed exceptions (confirmed):** the link to the other language ("EN" on the Persian site, "Persian" on the English one), email and web addresses, and foreign words an author writes inside an article on purpose.

## How the testing works

- Everything runs on the **local site**. The database is backed up first.
- Content is created **through the real dashboard**, the way the content manager does it, using a temporary Editor account. Test items are named `SJTEST` and removed at the end.
- Each check is done in the Persian site and in the English site, with its own status.
- **When something fails:** clear bugs are fixed and tested again, together with anything the fix could affect. Changes to design, wording or behaviour are listed for Farhad to decide.
- The live site is only read, never changed. Its checks (section W) come after the upload.

**Status words:** Not started, Pass, Fixed (failed, repaired, passes now), Open (not solved yet), Decision (needs Farhad or the client), n/a.

## Order of work

1. Preparation, then content types (A to K)
2. Dates, categories, media and the editor's daily work (L to O)
3. Homepage, menus and other pages (P to R)
4. Language separation, across everything built so far (S)
5. Settings, roles, security, search engines (T to V)
6. Phones, browsers, accessibility, speed, then a full second pass over anything fixed
7. Upload and live check (W)

---

## Part 1: content types

Every type gets the same eight tests, with its own fields and places. "Persian" means a Persian item on the Persian site; "English" means an English item on the English site.

### A. Articles (مقالات)

| # | Test | It passes when | Persian | English | Notes |
|---|---|---|---|---|---|
| A1 | Create and publish | It publishes without an error and appears in the topic page, the homepage articles section and header, "most viewed" | Pass | Pass |  |
| A2 | Stays in its own language | It appears nowhere on the other language's site, and opening it under the other language's address never shows it there | Pass | Pass |  |
| A3 | Every field | Saved, still there after reloading, and shown correctly on the page. Fields: Title, text, subtitle, summary, featured image, byline, author note, tags, main topic, header image position | Pass | Pass |  |
| A4 | Categories | Topic: choose one, choose several, add a new one from the editor, change it. No topic chosen. The item moves to the right category page each time | Pass | Fixed | English pages showed Persian category names or addresses when no English name existed |
| A5 | Edit date, time and address (slug) | Changed from the editor and from Quick Edit. The page, the lists and the sorting follow, and the old address leads to the new one | Pass | Pass |  |
| A6 | Draft, scheduled, private, unpublish, trash, restore | Visitors see it only when it should be visible, and a scheduled item publishes itself | Pass | Pass | Includes a scheduled article publishing itself |
| A7 | Optional fields left empty; very long title | No empty boxes, broken images, dead buttons or overflowing text | Pass | Pass |  |
| A8 | Its own page | Layout, breadcrumb, date, related items, sharing, PDF view and download where the type has them, on desktop and phone | Pass | Pass |  |

### B. Reports (گزارش)

| # | Test | It passes when | Persian | English | Notes |
|---|---|---|---|---|---|
| B1 | Create and publish | It publishes without an error and appears in the Reports page and the homepage reports carousel, and not among the ordinary articles unless the current design intends it | Pass | Pass |  |
| B2 | Stays in its own language | It appears nowhere on the other language's site, and opening it under the other language's address never shows it there | Pass | Pass |  |
| B3 | Every field | Saved, still there after reloading, and shown correctly on the page. Fields: Same fields as an article, plus the Report box | Pass | Pass |  |
| B4 | Categories | Report box ticked, then unticked. A topic chosen as well. The item moves to the right category page each time | Pass | Fixed | English pages showed Persian category names or addresses when no English name existed |
| B5 | Edit date, time and address (slug) | Changed from the editor and from Quick Edit. The page, the lists and the sorting follow, and the old address leads to the new one | Pass | Pass |  |
| B6 | Draft, scheduled, private, unpublish, trash, restore | Visitors see it only when it should be visible, and a scheduled item publishes itself | Pass | Pass |  |
| B7 | Optional fields left empty; very long title | No empty boxes, broken images, dead buttons or overflowing text | Pass | Pass |  |
| B8 | Its own page | Layout, breadcrumb, date, related items, sharing, PDF view and download where the type has them, on desktop and phone | Pass | Pass |  |

### C. Translations (ترجمه)

| # | Test | It passes when | Persian | English | Notes |
|---|---|---|---|---|---|
| C1 | Create and publish | It publishes without an error and appears in the Translation page and the homepage translation section | Pass | Pass |  |
| C2 | Stays in its own language | It appears nowhere on the other language's site, and opening it under the other language's address never shows it there | Pass | Pass |  |
| C3 | Every field | Saved, still there after reloading, and shown correctly on the page. Fields: Same fields as an article, plus the "Show in Translation" switch, original author and translator | Pass | Pass |  |
| C4 | Categories | Switch on, then off. A topic chosen as well. The item moves to the right category page each time | Pass | Fixed | English pages showed Persian category names or addresses when no English name existed |
| C5 | Edit date, time and address (slug) | Changed from the editor and from Quick Edit. The page, the lists and the sorting follow, and the old address leads to the new one | Pass | Pass |  |
| C6 | Draft, scheduled, private, unpublish, trash, restore | Visitors see it only when it should be visible, and a scheduled item publishes itself | Pass | Pass |  |
| C7 | Optional fields left empty; very long title | No empty boxes, broken images, dead buttons or overflowing text | Pass | Pass |  |
| C8 | Its own page | Layout, breadcrumb, date, related items, sharing, PDF view and download where the type has them, on desktop and phone | Pass | Pass |  |

### D. Publication issues (شماره‌های نشریه)

| # | Test | It passes when | Persian | English | Notes |
|---|---|---|---|---|---|
| D1 | Create and publish | It publishes without an error and appears in the publication archive, the Publications page, the homepage publications section and the header card | Pass | Pass |  |
| D2 | Stays in its own language | It appears nowhere on the other language's site, and opening it under the other language's address never shows it there | Pass | Pass |  |
| D3 | Every field | Saved, still there after reloading, and shown correctly on the page. Fields: Issue number, custom title, cover, PDF, table of contents, header description | Pass | Pass |  |
| D4 | Categories | Publication and period (دوره) chosen, changed, new one added. The item moves to the right category page each time | Decision | Decision | An item without a category is not on the section page. See decision 1 |
| D5 | Edit date, time and address (slug) | Changed from the editor and from Quick Edit. The page, the lists and the sorting follow, and the old address leads to the new one | Pass | Pass |  |
| D6 | Draft, scheduled, private, unpublish, trash, restore | Visitors see it only when it should be visible, and a scheduled item publishes itself | Pass | Pass |  |
| D7 | Optional fields left empty; very long title | No empty boxes, broken images, dead buttons or overflowing text | Pass | Pass |  |
| D8 | Its own page | Layout, breadcrumb, date, related items, sharing, PDF view and download where the type has them, on desktop and phone | Decision | Decision | Text written in the editor is not shown on the issue page. See decision 2 |

### E. Library books (کتابخانه)

| # | Test | It passes when | Persian | English | Notes |
|---|---|---|---|---|---|
| E1 | Create and publish | It publishes without an error and appears in the collection page, the Library page and the homepage library section | Pass | Pass |  |
| E2 | Stays in its own language | It appears nowhere on the other language's site, and opening it under the other language's address never shows it there | Pass | Pass |  |
| E3 | Every field | Saved, still there after reloading, and shown correctly on the page. Fields: Title, subtitle, author/source, cover, PDF, summary | Pass | Pass |  |
| E4 | Categories | Collection chosen, changed, new one added. The item moves to the right category page each time | Decision | Decision | An item without a category is not on the section page. See decision 1 |
| E5 | Edit date, time and address (slug) | Changed from the editor and from Quick Edit. The page, the lists and the sorting follow, and the old address leads to the new one | Pass | Pass |  |
| E6 | Draft, scheduled, private, unpublish, trash, restore | Visitors see it only when it should be visible, and a scheduled item publishes itself | Pass | Pass |  |
| E7 | Optional fields left empty; very long title | No empty boxes, broken images, dead buttons or overflowing text | Pass | Pass |  |
| E8 | Its own page | Layout, breadcrumb, date, related items, sharing, PDF view and download where the type has them, on desktop and phone | Pass | Pass |  |

### F. Party publications (انتشارات حزب)

| # | Test | It passes when | Persian | English | Notes |
|---|---|---|---|---|---|
| F1 | Create and publish | It publishes without an error and appears in the Party Publications page and its homepage section | Pass | Pass |  |
| F2 | Stays in its own language | It appears nowhere on the other language's site, and opening it under the other language's address never shows it there | Pass | Pass |  |
| F3 | Every field | Saved, still there after reloading, and shown correctly on the page. Fields: Title, subtitle, cover, PDF, summary, text | Pass | Pass |  |
| F4 | Categories | No categories, by design: confirm none is offered | n/a | n/a | This type has no categories |
| F5 | Edit date, time and address (slug) | Changed from the editor and from Quick Edit. The page, the lists and the sorting follow, and the old address leads to the new one | Pass | Pass |  |
| F6 | Draft, scheduled, private, unpublish, trash, restore | Visitors see it only when it should be visible, and a scheduled item publishes itself | Pass | Pass |  |
| F7 | Optional fields left empty; very long title | No empty boxes, broken images, dead buttons or overflowing text | Pass | Pass |  |
| F8 | Its own page | Layout, breadcrumb, date, related items, sharing, PDF view and download where the type has them, on desktop and phone | Pass | Pass |  |

### G. Party documents (اسناد حزب)

| # | Test | It passes when | Persian | English | Notes |
|---|---|---|---|---|---|
| G1 | Create and publish | It publishes without an error and appears in the category page, the Party Documents page and the homepage documents section | Pass | Pass |  |
| G2 | Stays in its own language | It appears nowhere on the other language's site, and opening it under the other language's address never shows it there | Pass | Pass |  |
| G3 | Every field | Saved, still there after reloading, and shown correctly on the page. Fields: Title, subtitle, serial number, PDF, summary, text | Pass | Pass |  |
| G4 | Categories | Document category chosen, changed, new one added. The item moves to the right category page each time | Decision | Decision | An item without a category is not on the section page. See decision 1 |
| G5 | Edit date, time and address (slug) | Changed from the editor and from Quick Edit. The page, the lists and the sorting follow, and the old address leads to the new one | Pass | Pass |  |
| G6 | Draft, scheduled, private, unpublish, trash, restore | Visitors see it only when it should be visible, and a scheduled item publishes itself | Pass | Pass |  |
| G7 | Optional fields left empty; very long title | No empty boxes, broken images, dead buttons or overflowing text | Pass | Pass |  |
| G8 | Its own page | Layout, breadcrumb, date, related items, sharing, PDF view and download where the type has them, on desktop and phone | Pass | Fixed | Category separator was the Persian one |

### H. Leaflets (تراکت‌ها)

| # | Test | It passes when | Persian | English | Notes |
|---|---|---|---|---|---|
| H1 | Create and publish | It publishes without an error and appears in the Leaflets page and the homepage leaflet strip; the image opens in the large viewer with next/previous | Pass | Pass |  |
| H2 | Stays in its own language | It appears nowhere on the other language's site, and opening it under the other language's address never shows it there | Pass | Pass |  |
| H3 | Every field | Saved, still there after reloading, and shown correctly on the page. Fields: Title, text, image | Pass | Pass |  |
| H4 | Categories | No categories, by design: confirm none is offered | n/a | n/a | This type has no categories |
| H5 | Edit date, time and address (slug) | Changed from the editor and from Quick Edit. The page, the lists and the sorting follow, and the old address leads to the new one | Pass | Pass |  |
| H6 | Draft, scheduled, private, unpublish, trash, restore | Visitors see it only when it should be visible, and a scheduled item publishes itself | Pass | Pass |  |
| H7 | Optional fields left empty; very long title | No empty boxes, broken images, dead buttons or overflowing text | Pass | Pass | A leaflet needs an image: without one it is not listed, by design |
| H8 | Its own page | Layout, breadcrumb, date, related items, sharing, PDF view and download where the type has them, on desktop and phone | Fixed | Fixed | Breadcrumb said "Topics"; now "Leaflets" |

### I. Announcements (اطلاعیه‌ها)

| # | Test | It passes when | Persian | English | Notes |
|---|---|---|---|---|---|
| I1 | Create and publish | It publishes without an error and appears in the Announcements page and the homepage announcement panel | Pass | Pass |  |
| I2 | Stays in its own language | It appears nowhere on the other language's site, and opening it under the other language's address never shows it there | Pass | Pass |  |
| I3 | Every field | Saved, still there after reloading, and shown correctly on the page. Fields: Title, text | Pass | Pass |  |
| I4 | Categories | No categories, by design: confirm none is offered | n/a | n/a | This type has no categories |
| I5 | Edit date, time and address (slug) | Changed from the editor and from Quick Edit. The page, the lists and the sorting follow, and the old address leads to the new one | Pass | Pass |  |
| I6 | Draft, scheduled, private, unpublish, trash, restore | Visitors see it only when it should be visible, and a scheduled item publishes itself | Pass | Pass |  |
| I7 | Optional fields left empty; very long title | No empty boxes, broken images, dead buttons or overflowing text | Pass | Pass |  |
| I8 | Its own page | Layout, breadcrumb, date, related items, sharing, PDF view and download where the type has them, on desktop and phone | Pass | Pass |  |

### J. Picks (گزیده‌ها)

| # | Test | It passes when | Persian | English | Notes |
|---|---|---|---|---|---|
| J1 | Create and publish | It publishes without an error and appears in the Picks page and the homepage picks panel | Pass | Pass |  |
| J2 | Stays in its own language | It appears nowhere on the other language's site, and opening it under the other language's address never shows it there | Pass | Pass |  |
| J3 | Every field | Saved, still there after reloading, and shown correctly on the page. Fields: Title, text, image, summary, author | Pass | Pass |  |
| J4 | Categories | Pick category chosen, changed, new one added. The item moves to the right category page each time | Pass | Fixed | English pages showed Persian category names or addresses when no English name existed |
| J5 | Edit date, time and address (slug) | Changed from the editor and from Quick Edit. The page, the lists and the sorting follow, and the old address leads to the new one | Pass | Pass |  |
| J6 | Draft, scheduled, private, unpublish, trash, restore | Visitors see it only when it should be visible, and a scheduled item publishes itself | Pass | Pass |  |
| J7 | Optional fields left empty; very long title | No empty boxes, broken images, dead buttons or overflowing text | Pass | Pass |  |
| J8 | Its own page | Layout, breadcrumb, date, related items, sharing, PDF view and download where the type has them, on desktop and phone | Pass | Pass |  |

### K. Pages (برگه‌ها)

| # | Test | It passes when | Persian | English | Notes |
|---|---|---|---|---|---|
| K1 | About, Contact | Editable, and shown in the right language. The English page opens from the English menu and from `/en/about/`, `/en/contact/` | Pass | Fixed | English contact page had no form, and once shown it refused every message. `/en/about/` and `/en/contact/` led to Persian |
| K2 | Create a new ordinary page | Publishes, and appears only in its own language | Pass | Pass | Old address of a renamed ordinary page gives 404 (WordPress does this for pages) |
| K3 | Section pages (Topics, Library, Reports, Leaflets and others) | Editing or renaming one does not break its list | Open | Open | Lists checked. Renaming the section pages themselves was not tried |
| K4 | Leftover pages (WordPress "Sample Page", draft "Privacy Policy") | Found, and listed for removal or completion | Decision | Decision | "Sample Page" is published; "Privacy Policy" is a draft. See decision 5 |

## Part 2: the content manager's daily work

### L. Dates, time and author

| # | Test | It passes when | Persian | English | Notes |
|---|---|---|---|---|---|
| L1 | Date format | Persian site: Solar Hijri, Persian digits, Dari month names. English site: Gregorian, English month names | Pass | Pass |  |
| L2 | Date picker in every type | Opens and saves in the Persian dashboard and in the English one | Pass | Pass | All nine types. Local site; the live site is W4 |
| L3 | Dates around midnight, month end and leap year | The same day in the editor, the list and the page. Kabul time zone | Pass | Pass | 23:59 and 00:01 around the new year, and 30 Hut in a leap year |
| L4 | Author, byline, author note, translator | Editable. Shown where designed, hidden when empty, and never the login name | Pass | Pass | Byline, note and translator are stored but not shown publicly, by the client's earlier request |
| L5 | Reading time, word count, view count | Correct for both languages. Views count once per visit and don't mix languages | Pass | Pass |  |

### M. Categories

| # | Test | It passes when | Persian | English | Notes |
|---|---|---|---|---|---|
| M1 | Add, rename, delete in each of the six groups (topics, publications, library, party documents, reports, picks) | Works from the dashboard. The item count is correct for each language | Pass | Pass |  |
| M2 | English name and English address | Used on the English site. If the English name is empty, no Persian name is shown to English visitors | Pass | Fixed | A category without an English name is now hidden in English |
| M3 | "Show in" setting: both, Persian only, English only | The category disappears from the other site's lists, menus, footer and homepage | Fixed | Fixed | Reports, picks and tags ignored the setting |
| M4 | Order and sub-categories | The set order is used everywhere; the depth limit works and explains itself | Open | Open | Two-level limit works and explains itself. Changing the order was not tried |
| M5 | Delete a category that has content; move content to another category | Nothing is lost. The content moves to "uncategorized" or the chosen category | Fixed | Fixed | An item that still had another category was also given an unrelated one |
| M6 | Category page with none, one and many items | A clear message when empty; page 2 and beyond work | Fixed | Fixed | Four lists showed nothing when empty; now a short message. Page 2 works |

### N. Images, PDFs and the media library

| # | Test | It passes when | Persian | English | Notes |
|---|---|---|---|---|---|
| N1 | Upload an image | Resized correctly, sharp and not badly cut in every card | Pass | Pass |  |
| N2 | No featured image | The standard replacement image shows, never an empty box | Pass | Pass |  |
| N3 | Upload a PDF; try a wrong file type in a PDF field | The PDF opens and downloads with the correct size shown. The wrong type is refused | Pass | Pass | PHP, SVG and fake PDF files refused; an image in a PDF field is dropped |
| N4 | Replace or delete a file already in use | The page updates, or stays tidy without it | Pass | Pass |  |
| N5 | Folders (FileBird) | Create, move and find files | Open | Open | FileBird folders were not tested |

### O. Editing screens

| # | Test | It passes when | Persian | English | Notes |
|---|---|---|---|---|---|
| O1 | Text formatting | Headings, lists, quotes, links, tables, footnotes, images and video look right, and run right-to-left or left-to-right as they should | Pass | Pass | Headings, quotes, lists, tables. Video and footnotes not tried |
| O2 | Content lists: search, filters, language filter, columns, sorting | Correct results for each type | Pass | Pass | The Pages list has no language filter and shows both languages |
| O3 | Quick Edit and bulk edit | Save correctly and never lose the language or other fields | Pass | Pass |  |
| O4 | Linking a Persian item with its English version | The language link on each opens the other. With no version, it goes to a sensible page, never a 404 | Pass | Pass |  |
| O5 | Change an item's language after publishing | It moves fully to the other site | Pass | Pass |  |
| O6 | Dashboard in one language | Menus, fields and messages of our own features are fully Persian or fully English | Pass | Fixed | Five texts of "Show in" were Persian in the English dashboard |
| O7 | Sample content label (`[نمونه]`) | The label works, and all sample items are listed for removal before handover | Decision | Decision | See decision 5 |

## Part 3: the public site

### P. Homepage

| # | Test | It passes when | Persian | English | Notes |
|---|---|---|---|---|---|
| P1 | All seven header designs | Each works with a long title, no image and no issue. Each language has its own choice | Pass | Pass | All seven load without errors in both languages. Not tried without an image |
| P2 | Both top-bar designs | Logo, name, date and menu are right in each | Pass | Pass | All five top bars; "two-tier" also on phones |
| P3 | Every homepage section | Correct items, newest first, correct number, and "see all" opens the right page | Pass | Pass |  |
| P4 | Section with no content | Hidden cleanly, with no gap | Open | Open | Not repeated in this review |
| P5 | Carousels, sliders and tabs | Buttons, swiping and keyboard work | Fixed | Fixed | Arrows fought with the automatic movement, and did nothing at first in English. Swiping by finger not tried |
| P6 | A sticky/pinned article | Behaves as designed | Open | Open | Not tried |
| P7 | Page loading screen | Appears and disappears, and never blocks the site | Pass | Pass |  |

### Q. Menus, footer and links

| # | Test | It passes when | Persian | English | Notes |
|---|---|---|---|---|---|
| Q1 | Main menu, dropdowns, phone menu | Every link opens the right page in the same language | Pass | Fixed | See Q4 |
| Q2 | Language link on every kind of page | Opens the same page in the other language, or the nearest sensible one | Pass | Pass | 98 different links on 233 pages |
| Q3 | Footer: logo, text, menus, social links, copyright | Correct and in one language | Pass | Pass |  |
| Q4 | Editing menus in the dashboard | Added, removed and reordered items show on the site | Pass | Fixed | Added items showed Persian names in English, and a link to another website became "Home" |
| Q5 | Automatic scan of every link and image on the whole site | No broken link, no missing image | Pass | Fixed | English publication period pages gave 404 |
| Q6 | Breadcrumbs, page numbers, "back to top" | Correct on every kind of page | Fixed | Fixed | Leaflet breadcrumb |

### R. Search, contact, error page

| # | Test | It passes when | Persian | English | Notes |
|---|---|---|---|---|---|
| R1 | Search from the top bar, footer, phone menu and search page | Finds every content type, only in the current language | Decision | Decision | Finds seven types, never the other language. Announcements, leaflets and picks are not searched. See decision 3 |
| R2 | Search with no result, empty search, half-spaces, ي/ی and ك/ک | A clear message; Persian spelling variants are handled sensibly | Fixed | Fixed | ي and ك now match ی and ک; filter links keep the search words |
| R3 | Contact form: correct, incomplete, wrong email, spam | The message arrives. Errors are clear and in the page's language. Spam is stopped | Pass | Fixed | See K1. Real delivery is W5; spam not tried |
| R4 | Contact topics and receiving address in Settings | A change takes effect on the form | Pass | Fixed | First save of the English topics turned them into "Array" |
| R5 | 404 page | In the visitor's language, with useful links and a real 404 code | Pass | Pass |  |

## Part 4: language separation (critical)

### S. Persian and English never mix

| # | Test | It passes when | Persian | English | Notes |
|---|---|---|---|---|---|
| S1 | Automatic text scan of **every** public page | No Persian letters on English pages and no English sentences on Persian pages. Every find is listed with its page | Pass | Decision | Clean, except one local article and sample items. See S10 |
| S2 | Hidden text | Tab titles, image descriptions, screen-reader labels, buttons, placeholders and form messages are in one language | Pass | Pass |  |
| S3 | Digits and punctuation | ۱۲۳ and «» on the Persian site, 123 and "" on the English one | Pass | Fixed | Search results used «» in English |
| S4 | Lists, related items, "most viewed", previous/next | Only items of the same language | Pass | Pass |  |
| S5 | Opening an item under the wrong language's address | Goes to the right address | Pass | Fixed | English items now have their own /en/ address everywhere |
| S6 | News feed (RSS) and sitemap | Each language only lists its own items, with names in that language | Pass | Fixed | There was no English feed; now `/en/feed/` |
| S7 | Google and Facebook/Telegram preview | Title, description, site name and image in the page's language | Decision | Decision | Correct language. The tagline is still the old text. See decision 6 |
| S8 | Direction, fonts and layout | Right-to-left or left-to-right throughout, with arrows and icons pointing the right way | Pass | Fixed | Contact form ran right-to-left; the date was cut on phones |
| S9 | Side-by-side mirror check | Every page type, section, menu item and field in Persian has its English equal. Differences are listed | Pass | Pass |  |
| S10 | Items with a wrong or missing language setting | Found and listed: for example an "English" article whose title is Persian | n/a | Decision | One "English" article has Persian title, text and tags (local ID 344) |
| S11 | New item created in each dashboard language | Gets the right language by default, and the choice is easy to see | Fixed | Fixed | Items saved outside the editor got no language and appeared nowhere |

## Part 5: settings, people and safety

### T. Settings screens

| # | Test | It passes when | Status | Notes |
|---|---|---|---|---|
| T1 | Interface texts, contact topics, social links, loading screen, video guide | Each setting saves and has its effect, separately per language where offered | Fixed | Interface texts are now separate per language; before, a Persian text also appeared in English |
| T2 | "Hide the English version" switch | On: English is unreachable, and missing from the menu, sitemap and Google. Off: everything returns | Fixed | Google could still see an English link |
| T3 | Customizer: site name, logo, icon, footer texts | Saved and shown | Open | Not tried in this review |
| T4 | Move content between categories | Works and reports what it did | Pass |  |

### U. Users and security

| # | Test | It passes when | Status | Notes |
|---|---|---|---|---|
| U1 | Administrator, Editor, Author, Contributor | Each can do its job and nothing more. The Editor can manage all content types, dates and categories | Fixed | Authors could change the homepage header; now only Editors and above |
| U2 | Dashboard language per user | Remembered for each user | Pass |  |
| U3 | Login, wrong password, forgotten password, log out, private login address | Work, and give no useful hints to attackers | Fixed | Login revealed which usernames exist; private login page answered with code 404. A real reset email was not tried |
| U4 | Safety basics | Login names not exposed, version hidden, unsafe code in fields made harmless, uploads restricted, security headers present | Fixed | Login names were visible through author pages and the public data address; safety headers added |
| U5 | Error log during the whole test | No errors from our own code | Pass | Only the crash tests of U7, before the fix |
| U6 | Fresh install, and update over the old version | Both work and no content changes | Fixed | Update rehearsed on a copy running the live version: no content changed. Theme before plugin crashed pages; it now shows a short notice. A fresh install was not tried |
| U7 | Our plugin switched off | The site shows a notice instead of crashing, and content returns when it is switched on | Fixed | Every page crashed. Visitors now see a short "being updated" page, and the dashboard shows a notice |
| U8 | Backup | A backup can be made. Automatic daily backup on the live site is confirmed | Open | Local backup made. Live: W7 |

### V. Quality

| # | Test | It passes when | Persian | English | Notes |
|---|---|---|---|---|---|
| V1 | Phone, tablet, laptop, wide screen, for every page type | Nothing cut off, overlapping or scrolling sideways | Fixed | Fixed | 42 pages at 3 widths. Search filters overflowed on phones |
| V2 | Chrome, Edge, Firefox; Safari/iPhone | Works the same. Safari needs a real iPhone, so this one needs Farhad's help | Open | Open | Checked in a Chromium browser only. Firefox and iPhone need Farhad |
| V3 | Keyboard, contrast, image descriptions, screen reader order | Meets the common accessibility standard (WCAG AA) | Fixed | Fixed | Unnamed image links repaired; keyboard menu works. Contrast not measured |
| V4 | Browser errors | No script errors on any page type | Pass | Pass |  |
| V5 | Speed | Measured on the homepage, an article and a list, with the slowest points listed | Pass | Pass | Local: homepage about 0.5 to 0.9 s and 2 MB, other pages about 0.2 s. English item links pass through one redirect (later improvement) |
| V6 | Printing, sharing buttons, JavaScript off | Pages stay readable and usable | Open | Open | Text stays visible without JavaScript. Printing not tried |

## Part 6: live site, after the upload

### W. Go-live

| # | Test | It passes when | Status | Notes |
|---|---|---|---|---|
| W1 | Backup, then upload plugin 1.27.1 and theme 1.53.2 | Installed without errors (done by Farhad) | Not started | |
| W2 | Opening the Dashboard once | Leaflets page, Reports link and English names appear | Not started | |
| W3 | Read-only scan of the live site: links, language separation, codes, HTTPS | Same results as on the local site | Not started | |
| W4 | Date picker with the live site's Persian Calendar version | Works (Farhad checks, or updates the plugin) | Not started | |
| W5 | Contact form | A real message arrives at the client's address (sent by Farhad) | Not started | |
| W6 | Sample content | All `[نمونه]` items removed or hidden | Not started | |
| W7 | Wordfence, automatic backup, HTTPS, file editing switched off | Confirmed on the live server | Not started | |
| W8 | Handover | Guide up to date, accounts created for the client's team, final version tagged | Not started | |

---

## Already noticed, to check first

These came up while preparing this plan. None is confirmed as a fault yet.

| Where | What | Test |
|---|---|---|
| `/en/about/`, `/en/contact/` | Seem to lead to the Persian page although an English page exists (`about-en`, `contact-en`) | K1 |
| News feed links on English pages | Their hidden titles contain Persian | S6 |
| Site tagline | Still the old Persian text, with no English version | S7 |
| One local "English" article | Persian title and text | S10 |
| "Sample Page" | Published, from the WordPress installation | K4 |

## Decisions (approved 2026-12-29)

| # | Question | Recommendation |
|---|---|---|
| 1 | May clear bugs be fixed during the test? | Yes. Anything about design, wording or behaviour is asked first |
| 2 | Are the exceptions listed under the main rule fine? | Yes |
| 3 | An English category without an English name: hide it, or show it in Persian? | Hide it until a name is written |

## Decisions needed

| # | Question | Recommendation |
|---|---|---|
| 1 | An issue, book or party document published without a category does not appear on its section page | File it under "Uncategorized" automatically |
| 2 | Text written in the editor of an issue is not shown on the issue page | Show it, as on books |
| 3 | Announcements, leaflets and picks are not in the search | Add them |
| 4 | Every book page names the same editor, "م. صالح". "M. Saleh" in English is my spelling | Confirm the spelling, or make it a field per book |
| 5 | Sample items, "Sample Page" and the empty "Privacy Policy" draft | Delete before handover |
| 6 | The site tagline (shown by Google) is old text, with none in English | Send new text for both languages |

## Problems found and fixed

Every row marked Fixed above names its problem. The serious ones:

| Test | Problem | Result |
|---|---|---|
| Q2, S5 | An English item with a Persian version opened the Persian page. Found after the first review; it came from a fix made during it | Fixed in 1.27.1. 168 pages and every link rechecked |
| K1, R3 | English visitors could not contact the party: no form, and every message refused. The live site also has no form there | Fixed |
| U7 | Switching our plugin off crashed every page | Fixed |
| M2, Q4, T1 | Persian category names, menu items and interface texts on the English site | Fixed |
| Q5, S6 | English period pages and the English feed gave 404 | Fixed |
| U1, U3, U4 | Authors could change the homepage header; login names were public | Fixed |
| S11 | Items saved outside the editor were invisible on both sites | Fixed |

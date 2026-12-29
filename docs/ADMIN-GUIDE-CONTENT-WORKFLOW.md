# Shola Jawid — Content Workflow Guide (Persian + English)

This is the script for the client walkthrough video: how to publish content in Persian,
how to publish content in English, and how to make sure the two never get mixed up.
Each section names the exact field/button the editor will see on screen.

---

## 0. The one idea to repeat at the start of the video

There are **not two separate websites**. It's one WordPress site, and every single
piece of content — an article, an issue, a document, an announcement — has one extra
field on it called **زبان** ("Language"), set to either **فارسی** or **English**.
That one field is the entire mechanism. Nothing else about how you write or publish
changes between the two languages.

So the golden rule for the whole video: **before you touch anything else, check that
field.** Everything else follows from it.

---

## 1. Your personal "working language" switch (admin bar)

At the very top of every wp-admin screen, in the dark toolbar, there's a label that
reads **"زبان پیشخان: فارسی"** (or **English**). Hover it to see the two options.

- This does **not** change the live website — it only changes **your own view of
  wp-admin**. It's a personal, per-logged-in-user setting.
- Flip it to English and your *entire* dashboard switches with it: every menu,
  every button, every screen label — "Posts" instead of "نوشته‌ها", "Publish" instead
  of "انتشار" — and the whole layout mirrors left-to-right instead of right-to-left.
  Flip it back to فارسی and everything reverts, direction included. It's the same
  idea as changing the language on your phone's settings screen — the content on the
  phone doesn't change, just the buttons around it.
- It also still does the convenience thing it always did: a brand-new post you open
  while this is set to English starts with its own **زبان** field already set to
  English, so you don't have to change that dropdown by hand every time. (If you ever
  see a brand-new post *not* pre-set to match — that's worth mentioning to the
  developer; it should always match.)
- If you're about to spend the next hour writing English content, switch this to
  English first. Work however you like otherwise — this is about your own comfort
  reading the dashboard, not a requirement for anything else in this guide to work.

---

## 2. Publishing in Persian — nothing has changed

This is exactly the workflow your team already knows. Write the post, pick its
Topics (موضوعات), add a featured image, publish. The **زبان** field on the post will
already say **فارسی** by default — you don't need to touch it unless something looks
wrong.

Show this on screen first, briefly, so the video establishes "this part is the same
as before" before introducing anything new.

---

## 3. Publishing in English — step by step

Use an **Article** (نوشته/Post) as the example on screen, since it's the most common
content type; the exact same two fields appear in the sidebar of every other content
type (Issue, Document, Party Publication, Party Document, Leaflet, Editor's Pick,
Announcement, Page) — same labels, same position, same rule.

1. Click **Add New** for whichever content type you're writing (Articles, Issues,
   Documents, etc.) — the **same** "Add New" button used for Persian. There is no
   separate "Add New English Article" button anywhere, and there shouldn't be.
2. Write the title and body in English, as normal.
3. In the editing screen's right-hand sidebar, the very first box — above Topics,
   above everything else — is titled **"زبان و نسخهٔ ترجمه"**. This is true for
   every content type, including Article; it's the first thing you see, not
   something you have to scroll down for. Set the **زبان** dropdown to **English**.
4. Right below it is **"نسخهٔ ترجمه"** (Translation version) — a dropdown listing
   every *Persian* post of this same content type. **If this English piece is a
   translation of an existing Persian article**, select it here. This does two
   things automatically: it links both pieces together so the language-switcher
   button on the live site takes a reader straight to the matching version, and it
   links them the other way too (open the Persian original — you'll see this
   English piece already selected as its pair).
   - If there's no Persian original (this is English-only content), leave it on
     **"— بدون پیوند —"** (No link). That's completely normal and expected.
5. Assign **Topics** exactly the same way as a Persian post — **do not** look for or
   create an "English topics" list. Topics are shared: "اقتصاد" and "Economy" are the
   *same* category, just displayed in whichever language the visitor is reading in.
   If a topic's English label isn't showing correctly, that's a one-time setup task
   for the developer, not something to fix per-post.
6. Publish, exactly as normal.

**That's the entire difference: one dropdown set to English, and optionally one more
dropdown to link it to its Persian counterpart.** Everything else — featured image,
excerpt, formatting, categories — works identically in both languages.

---

## 4. How to check your English post actually landed in the right place

Right after publishing, click **View Post**. The URL in the address bar should start
with `sholajawid.com/en/...` — if it does, the content is correctly filed as English.
If the URL does **not** have `/en/` in it, go back and check the **زبان** field — it
was probably left on فارسی by mistake.

---

## 5. Category/topic visibility — "نمایش در" (a category setting, not a post setting)

This is a different, separate switch from a post's own **زبان** field — it lives on
the **category itself** (Topics, Library's categories, Party Documents' categories,
etc.), not on any individual article.

Categories are normally shared — one "World" topic works for both the Persian and
the English site. But sometimes a category genuinely only has content in one
language (e.g. a topic your organization only covers in Persian). For exactly that
case, every category's Add/Edit screen has a **"نمایش در"** ("Show in") dropdown with
three options:

- **هر دو زبان** (both languages) — the default, unchanged behavior.
- **فقط فارسی** (Persian only) — this category disappears from every English page
  (All Topics, footer, menus) — a visitor going directly to its English URL is sent
  to the English homepage instead.
- **فقط انگلیسی** (English only) — same thing in reverse.

**Important:** this only hides the category from the *public* site in the excluded
language. In wp-admin, every editor always sees every category, in both admin
languages, no matter what this is set to — so you can still (knowingly) file an
English post under a Persian-only category if you really mean to. The dropdown
doesn't stop that; it's your team's judgment call, same as picking the right زبان
field on a post.

---

## 6. The "is the English site public yet" switch — who touches it, and when

Under **Settings → نسخهٔ انگلیسی سایت**, there's one checkbox:
**"لینک «EN / فارسی» را از سربرگ و منوی سایت پنهان کن"** ("hide the EN/Persian
link"). While it's checked, the English version stays completely private — invisible
to ordinary visitors, not findable in Google, but still fully viewable by anyone
logged into wp-admin (exactly how you're testing it right now).

- Leave this **checked** while your team is still building up the English content.
- Only **uncheck** it, once, when you're genuinely ready for the public to see the
  English version. This is a single site-wide switch, not something to toggle per
  post.

This same screen also has the site's English name/tagline fields — already filled
in, no action needed there unless the tagline is ever updated.

---

## 7. Common mistakes to call out explicitly in the video

- **Writing English content but forgetting to change زبان from فارسی.** This is the
  single most likely mistake — always the first thing to check if an English piece
  doesn't show up where expected.
- **Creating a brand-new Topic category "World (English)" instead of reusing the
  existing one.** Topics are shared across both languages — never create a
  parallel/duplicate set.
- **Assuming you need a separate login or separate dashboard for English.** You
  don't — same wp-admin, same account, same "Add New" buttons.
- **Un-checking the "hide" setting before the content is actually ready.** That
  setting is all-or-nothing for the whole English site, not per-article — treat it
  as a single launch switch, not a draft/publish toggle.
- **Confusing your own dashboard language (§1) with a piece of content's language.**
  Flipping the admin-bar switch to English changes what *you* see in wp-admin — it
  does not, by itself, publish anything in English. You still have to set that
  specific post's own **زبان** field and publish it. Two separate switches, on
  purpose: one is your personal preference, the other is what a visitor sees.
- **Confusing a category's "نمایش در" (§5) with a post's own زبان field.** The
  category setting hides the *category* from one language's public pages; it has no
  effect on which language an individual article is filed under.

---

## 8. Suggested video structure (timing is a guide, not a rule)

1. **(1 min)** The one-sentence explanation from §0 — one site, one language field.
2. **(1–2 min)** The admin-bar language switch (§1) — flip it live on screen so the
   dashboard visibly switches language and direction, then explain it's personal to
   you and doesn't publish anything by itself.
3. **(2 min)** Publish a Persian article start to finish — establish the familiar baseline.
4. **(4–5 min)** Publish an English article start to finish (§3) — this is the core of the video. Zoom in on the زبان dropdown and نسخهٔ ترجمه dropdown specifically; these are the two fields that matter.
5. **(1 min)** Click View Post, check the `/en/` URL (§4).
6. **(1–2 min)** A category's "نمایش در" setting (§5) — when a category only has content in one language.
7. **(2 min)** Show Settings → نسخهٔ انگلیسی سایت, explain the hide/unhide switch and when to use it (§6).
8. **(1–2 min)** Quick recap of the "common mistakes" list (§7) as a closing checklist.

Total: roughly 12–15 minutes — long enough to be thorough, short enough that the team will actually watch it in one sitting.

---

## 9. Homepage header, header image and footer text (added 2026-12-29)

- **Header template per language:** under **هدر صفحهٔ اصلی** (Homepage Header), each
  template has two switches: active in Persian and active in English. Only one can be
  active per language. If nothing is chosen for English, it uses the Persian choice.
  The article and the publication issue shown are always in the page's own language.
- **Header image:** when editing an article, **تصویر در هدر صفحهٔ اصلی** (Image in
  Homepage Header) sets which part of a tall image stays visible: top, center or bottom.
- **Footer text:** under **Appearance → Customize → Site Identity** there are two
  fields, one for Persian and one for English.

## 10. Names on the English site (added 2026-12-29)

- **Categories:** fill in **نام انگلیسی** (English Name). Without it, the category is hidden
  on the English site, even if "نمایش در" is set to both languages.
- **Menus:** a link to a category or page takes its English name by itself. Any other link
  with a Persian name appears only on the Persian site.
- **Interface texts:** Settings → **متن‌های رابط کاربری** has one column per language.
- **Contact page:** English visitors use their own form, with its own list of topics.

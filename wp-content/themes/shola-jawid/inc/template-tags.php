<?php
// inc/template-tags.php — presentation-only helper functions used by templates.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Convert ASCII digits (0-9) to Persian digits (۰-۹) — Persian pages only.
 *
 * WordPress's number_format_i18n() does NOT do this on this install —
 * confirmed empirically (site locale fa_AF): it only handles thousands
 * separators/decimal points and still outputs Latin digits, incorrectly
 * inserting a thousands separator for a bare year (e.g. "2,026"). v6's
 * own source confirms the actual convention: counts and years use
 * Persian digits everywhere, including inside .meta-mono/lang="en"
 * elements (main.css §… e.g. body-publications.html: `۳۲ ISSUES ·
 * ۲۰۱۸–۲۰۲۶`) — only English month abbreviations and technical units
 * (file sizes in MB/KB, via size_format()) stay Latin. Use this — never
 * number_format_i18n() alone — anywhere a count, year, or other
 * content-facing number is displayed.
 *
 * On an English (/en/) page this must stay Latin digits instead — added
 * 2026-11-27 after the English-rollout QA pass found every call-site
 * (card numbering badges) still showing Persian digits regardless of
 * language, since this function used to convert unconditionally.
 *
 * @param int|string $number Value to convert.
 * @return string
 */
function shola_to_persian_digits( $number ) {
	if ( ! is_rtl() ) {
		return (string) $number;
	}

	static $map = array(
		'0' => '۰',
		'1' => '۱',
		'2' => '۲',
		'3' => '۳',
		'4' => '۴',
		'5' => '۵',
		'6' => '۶',
		'7' => '۷',
		'8' => '۸',
		'9' => '۹',
	);
	return strtr( (string) $number, $map );
}

/**
 * Pagination "previous" arrow character, direction-aware.
 *
 * RTL: previous (newer) points → (toward the visual right, reading-start).
 * LTR: previous points ← instead — same meaning, mirrored arrow.
 *
 * @return string
 */
function shola_pagination_prev_text() {
	return is_rtl() ? '→' : '←';
}

/**
 * Pagination "next" arrow character, direction-aware. Mirror of
 * shola_pagination_prev_text() — see that function's docblock.
 *
 * @return string
 */
function shola_pagination_next_text() {
	return is_rtl() ? '←' : '→';
}

/**
 * The trailing arrow on every "see more" link (.link-more .arr — "همهٔ
 * مقالات ←" and the like, front-page.php and several template-parts).
 * Direction-aware for the same reason shola_pagination_prev_text()/
 * next_text() above already are: it was hardcoded as a literal `←`
 * everywhere, which reads correctly in RTL (pointing further along the
 * reading direction) but pointed backward once the English rollout put
 * the same markup on an LTR page — found live, 2026-11-27. Mirror this
 * exactly: `←` for RTL, `→` for LTR.
 *
 * @return string
 */
function shola_link_more_arrow() {
	return is_rtl() ? '←' : '→';
}

/**
 * Renders a paginate_links() page numbers strip safely — Persian digits
 * in the visible label, ASCII digits (untouched) inside every href.
 *
 * Bug fix, 2026-09-10: every archive/search template on this site called
 * shola_to_persian_digits() directly on each full `<a href="...">2</a>`
 * string from paginate_links(), converting *every* digit it found —
 * including inside the href. That silently broke pagination site-wide:
 * on search.php specifically, it corrupted the URL-encoded search query
 * (`%D8%A7...` → `%D۸%A۷...`, no longer valid percent-encoding) *and*
 * turned `/page/2/` into `/page/۲/`, which doesn't match WordPress's own
 * `page/([0-9]+)` rewrite rule (ASCII digits only) — a real 404, caught
 * live by Farhad clicking page 2 of a real search. On taxonomy archives
 * (pretty permalinks), the same `/page/۲/` corruption breaks the rewrite
 * match the same way; on the handful of static pages already using
 * query-string pagination (`?paged=2`), the digit inside `paged=2`
 * itself got corrupted instead, silently resetting to page 1 rather
 * than 404ing — different failure mode, same root cause.
 *
 * Fixed at the root, once, rather than patching each of the 8 templates
 * that had this pattern independently: protects every href="..." value
 * from the conversion (swapped out for a placeholder, converted back
 * after), so only the human-visible link text (page numbers, and any
 * digits WordPress puts in prev/next text) ever gets Persian digits.
 *
 * @param string $link_html One `<a>`/`<span>` string from paginate_links().
 * @return string
 */
function shola_persian_digits_pagination_link( $link_html ) {
	/*
	 * Bug fix within this same fix, caught live before shipping: the
	 * first version's placeholder was `{{SHOLA_HREF_0}}` — containing a
	 * digit, which shola_to_persian_digits() below then converted right
	 * along with everything else ({{SHOLA_HREF_۰}}), breaking the
	 * strtr() match on the way back out. wp_kses_post() at the call
	 * site then silently dropped the resulting malformed attribute-
	 * looking text, stripping the href entirely — worse than the
	 * original bug (no link at all, not just a broken one). Using a
	 * placeholder with no digits in it avoids the problem outright, and
	 * a single placeholder is enough since each call only ever handles
	 * one <a>/<span> string (at most one href to protect).
	 */
	$href = null;

	$link_html = preg_replace_callback(
		'/href="[^"]*"/',
		static function ( $matches ) use ( &$href ) {
			$href = $matches[0];
			return '{{SHOLA_HREF_PLACEHOLDER}}';
		},
		$link_html
	);

	$link_html = shola_to_persian_digits( $link_html );

	if ( null !== $href ) {
		$link_html = str_replace( '{{SHOLA_HREF_PLACEHOLDER}}', $href, $link_html );
	}

	return $link_html;
}


/**
 * Jalali (Dari) "month year" label for the `.issue-card-date` mono
 * contexts (issue/document/party-document cards, publication headers,
 * search results) — e.g. "سرطان ۱۴۰۵". Replaces the earlier
 * Gregorian-only `shola_get_english_month_abbr()`/`shola_get_gregorian_year()`
 * pair (v6's literal "MAR ۲۰۲۶" convention), removed 2026-09-05 per
 * Farhad: he flagged these as the one place on the site still showing
 * Gregorian dates while every article/announcement date elsewhere is
 * already Jalali via get_the_date() — an inconsistency, not a deliberate
 * split, once pointed out. Uses `wp_date()` so it goes through the same
 * Persian Calendar plugin + shola_convert_jalali_months_to_dari() hooks
 * as every other Jalali date on the site (confirmed working already via
 * shola_get_masthead_runner()'s `wp_date( 'l j F Y' )` call above).
 *
 * @param int|WP_Post|null $post Post ID/object. Defaults to the current post.
 * @return string
 */
function shola_get_jalali_month_year_label( $post = null ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	$datetime = get_post_datetime( $post );
	if ( ! $datetime ) {
		return '';
	}
	return wp_date( 'F Y', $datetime->getTimestamp() );
}

/**
 * Jalali year only (int), for the year-range convention in
 * shola_get_publication_meta_line() (e.g. "۳۲ ISSUES · ۱۳۹۷–۱۴۰۵") —
 * replaces shola_get_gregorian_year(), same 2026-09-05 consistency fix as
 * shola_get_jalali_month_year_label() above. Returns an ASCII int (not a
 * Persian-digit string) so callers can still `sort()` a list of these
 * before formatting for display, same as the Gregorian version did.
 *
 * @param int|WP_Post|null $post Post ID/object. Defaults to the current post.
 * @return int
 */
function shola_get_jalali_year( $post = null ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return 0;
	}
	$datetime = get_post_datetime( $post );
	if ( ! $datetime ) {
		return 0;
	}
	static $persian_to_ascii_digits = array(
		'۰' => '0',
		'۱' => '1',
		'۲' => '2',
		'۳' => '3',
		'۴' => '4',
		'۵' => '5',
		'۶' => '6',
		'۷' => '7',
		'۸' => '8',
		'۹' => '9',
	);
	$jalali_year                    = wp_date( 'Y', $datetime->getTimestamp() );
	return (int) strtr( $jalali_year, $persian_to_ascii_digits );
}

/**
 * Human-readable PDF file size in Persian digits (e.g. "۵۰۹ کیلوبایت")
 * for a `shcore_pdf_id` attachment. Wraps WordPress's `size_format()` —
 * which, like `number_format_i18n()` (see `shola_to_persian_digits()`
 * above), still returns Latin digits on this fa_AF install — through
 * `shola_to_persian_digits()`, so every PDF-size label site-wide comes
 * from one place instead of each template repeating the
 * `get_attached_file()`/`file_exists()`/`size_format()` dance on its
 * own. Added 2026-09-05 after Farhad flagged single-issue.php's PDF
 * size still showing Latin digits ("509") while the rest of the site's
 * numbers are Persian.
 *
 * @param int|string $attachment_id A `shcore_pdf_id` post-meta value.
 * @return string Persian-digit size string (e.g. "۵۰۹ کیلوبایت"), or
 *                '' if there's no valid attached file.
 */
function shola_get_pdf_size( $attachment_id ) {
	$attachment_id = (int) $attachment_id;
	if ( ! $attachment_id ) {
		return '';
	}
	$file = get_attached_file( $attachment_id );
	if ( ! $file || ! file_exists( $file ) ) {
		return '';
	}
	return shola_to_persian_digits( size_format( filesize( $file ) ) );
}

/**
 * Machine-readable ISO 8601 timestamp for `<time datetime="...">`
 * attributes. Must never be calendar/locale-converted regardless of what
 * human-readable text is shown next to it — HTML datetime attributes are
 * required to stay machine-parseable (Gregorian, ISO 8601) for
 * accessibility/microformat correctness. Uses get_post_datetime() (WP
 * core, 5.3+), which returns a real DateTimeImmutable from the post's raw
 * date, independent of any date_i18n()/get_the_date() filter — added
 * alongside the ParsiDate install (Phase 4.2, 2026-08-06) specifically so
 * these attributes can't be affected by it.
 *
 * @param int|WP_Post|null $post Post ID/object. Defaults to the current post.
 * @return string
 */
function shola_get_iso_datetime( $post = null ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	$datetime = get_post_datetime( $post );
	return $datetime ? $datetime->format( DATE_W3C ) : '';
}

/**
 * Small calendar glyph shown before the bare date on a card's byline —
 * added 2026-09-16 per Farhad's explicit ask for "a beautiful and
 * professional date icon" wherever a plain date appears beneath a card,
 * site-wide. Scoped deliberately narrow: only the shared `.card-byline`
 * pattern's actual `<time>` date (template-parts/cards/card.php,
 * template-parts/cards/announcement-spotlight.php's featured item, and
 * template-parts/search/result.php's article/note branch) — NOT the
 * already-labeled دت/dd "تاریخ نشر" rows on single-issue.php/single-
 * document.php/etc. (a different, already-explained UI pattern, not a
 * bare floating date), the compact secondary list rows
 * (.card-spotlight-more, .announce-list), or single-post pages' own
 * header byline — none of those are "a card."
 *
 * Stroke-based, 24x24 viewBox — matches the existing bell/share icon
 * style already used elsewhere in this theme (announcement-
 * spotlight.php's اطلاعیه type-label icon, the share-menu icons), not
 * card.php's own filled 16x16 type-label icons; a calendar reads more
 * as a clean, precise line-icon than a filled shape. Uses
 * `color: currentColor` (set via CSS on `.card-byline .glyph`, main.css)
 * so it automatically matches whichever text color `.card-byline` has
 * in each context (muted stone by default, white on the red spotlight
 * tile) with no per-context override needed.
 *
 * @return string Trusted, static inline SVG markup.
 */
function shola_date_icon() {
	return '<svg class="glyph" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>';
}

/**
 * Bell/notification glyph — added 2026-09-21 for the minimal_cover hero
 * publication card's new description strip (shola_render_hero_
 * publication_card_minimal(), .hero-pub-card-minimal-desc), per Farhad's
 * explicit ask for "something like a notification" icon before the
 * text, to give it a little personality and make its announcement-like
 * purpose immediately readable. Same path already used site-wide for
 * اطلاعیه‌ها (template-parts/cards/announcement-spotlight.php's
 * .type-label icon) — reused here as its own shared function rather
 * than duplicated inline, same convention as shola_date_icon()/
 * shola_word_count_icon() above.
 *
 * `$filled` param added 2026-09-24 for `feature_card`'s rail caption:
 * Farhad flagged the outline glyph as reading weak now that the
 * caption text itself was already bolded up for legibility, and asked
 * for a filled icon in the brand's winston-red instead. Kept as an
 * opt-in flag rather than a second function since the outline variant
 * is still correct for minimal_cover's own quieter caption.
 *
 * @param bool $filled Whether to return the solid/filled variant
 *                      instead of the default outline stroke icon.
 * @return string Trusted, static inline SVG markup.
 */
function shola_bell_icon( $filled = false ) {
	if ( $filled ) {
		return '<svg class="glyph" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a6 6 0 0 0-6 6c0 7-3 9-3 9h18s-3-2-3-9a6 6 0 0 0-6-6z"/><path d="M9.5 20a2.5 2.5 0 0 0 5 0h-5z"/></svg>';
	}
	return '<svg class="glyph" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>';
}

/**
 * Word-count glyph (three text lines) — added 2026-09-16 alongside
 * shola_date_icon()/shola_clock_icon() for single.php's redesigned
 * article-meta box (see .article-meta-box, main.css): Farhad flagged
 * the old single-line "۱۱۵۸ واژه · ۵ دقیقه خواندن" byline as cramped
 * and asked for word count, reading time, and the publication date
 * each on their own clearly-labeled line. Same stroke/24x24 convention
 * as shola_date_icon(), `currentColor` so it inherits `.article-meta-
 * row`'s own text color with no override needed.
 *
 * @return string Trusted, static inline SVG markup.
 */
function shola_word_count_icon() {
	return '<svg class="glyph" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h10"/></svg>';
}

/**
 * Clock glyph for reading time — see shola_word_count_icon() above for
 * the shared context/reasoning; same convention.
 *
 * @return string Trusted, static inline SVG markup.
 */
function shola_clock_icon() {
	return '<svg class="glyph" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/></svg>';
}

/**
 * Category/tag glyph for template-parts/cards/selected-row.php's گزیده‌ها
 * label — added 2026-09-16, per Farhad asking for a small icon next to
 * that label so it reads as more distinct/deliberate, not a size/color
 * request. `fill="currentColor"`, 16×16 viewBox — matches `.type-label`'s
 * own existing icon family (card.php's `$type_icon`, filled solid
 * shapes), not the stroke-based 24×24 family (shola_date_icon() and
 * friends above) used for byline/meta contexts — this icon sits inside
 * a `.type-label`, the same class card.php's icons already target.
 * `currentColor` fill means it automatically matches `.type-label`'s own
 * text color in every context (this component's --cream on the crimson
 * background included) with no separate color rule needed beyond what
 * already targets the text.
 *
 * @return string Trusted, static inline SVG markup.
 */
function shola_tag_icon() {
	return '<svg class="glyph" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M8.4 1.6 14 7.2a1.4 1.4 0 0 1 0 2l-4.8 4.8a1.4 1.4 0 0 1-2 0L1.6 8.4V2A.4.4 0 0 1 2 1.6h6.4Zm-3.9 3a1 1 0 1 0 0 2 1 1 0 0 0 0-2Z"/></svg>';
}

/**
 * Rewrites Jalali month names from the Iranian variant (فروردین,
 * اردیبهشت, ...) that the Persian Calendar plugin hardcodes, to the
 * Afghan Dari variant (حمل, ثور, ...) this site actually needs — found by
 * Farhad (2026-08-08), site-wide, matching the project's `fa_AF` locale
 * identity (CLAUDE.md, and the same reasoning that ruled out ParsiDate
 * for this project back in Phase 5.5).
 *
 * Persian Calendar has no built-in setting/filter for this (confirmed by
 * reading its source: the 12 names live in a hardcoded, non-filterable
 * `private $months_fa` property, and the plugin's only locale check
 * anywhere is `is_rtl()`, never `get_locale()`). Its month names only
 * ever reach a page as a substring of what it returns from the six
 * WordPress-core filters it hooks (`date_i18n`, `wp_date`,
 * `get_comment_date`, `get_comment_time`, `get_the_modified_date`,
 * `get_the_modified_time` — all at its own priority 10), so those are
 * the only stable interception points available without forking the
 * plugin. Registered at priority 20 (after the plugin's conversion) on
 * the same six hooks, doing a single-pass `strtr()` swap on the
 * resulting string.
 *
 * Deliberately anchored to the plugin's *public* contract (that it
 * filters these six hooks and outputs literal Persian month-name
 * strings) rather than any internal method/property — that public
 * contract is exactly what an update can't change without breaking the
 * plugin for its whole non-Afghan user base too, which is what makes
 * this survive plugin updates instead of reverting with them.
 *
 * @param string $formatted_date The date string as already formatted
 *                                (and possibly Jalali-converted) by
 *                                WordPress core / Persian Calendar.
 * @return string
 */
function shola_convert_jalali_months_to_dari( $formatted_date ) {
	static $map = array(
		'فروردین'  => 'حمل',
		'اردیبهشت' => 'ثور',
		'خرداد'    => 'جوزا',
		'تیر'      => 'سرطان',
		'مرداد'    => 'اسد',
		'شهریور'   => 'سنبله',
		'مهر'      => 'میزان',
		'آبان'     => 'عقرب',
		'آذر'      => 'قوس',
		'دی'       => 'جدی',
		'بهمن'     => 'دلو',
		'اسفند'    => 'حوت',
	);
	return strtr( $formatted_date, $map );
}
foreach ( array( 'date_i18n', 'wp_date', 'get_comment_date', 'get_comment_time', 'get_the_modified_date', 'get_the_modified_time' ) as $shola_jalali_hook ) {
	add_filter( $shola_jalali_hook, 'shola_convert_jalali_months_to_dari', 20 );
}
unset( $shola_jalali_hook );

/**
 * Site-wide excerpt-trim helper (spec-audit gap #28, 2026-10-02):
 * wp_trim_words()'s own default `$more` value is the HTML entity string
 * "&hellip;", not a literal "…" character — every call site across this
 * theme was passing that default through esc_html(), which escapes the
 * "&" and renders the literal text "&hellip;" on the page instead of an
 * ellipsis glyph, on any excerpt that actually gets truncated. Fixed by
 * always passing a real "…" (U+2026) explicitly, centralized here so no
 * call site can regress back to the broken default. Use this everywhere
 * an excerpt is trimmed for display — never call wp_trim_words() on an
 * excerpt directly in a new template.
 *
 * Second bug fixed here 2026-10-03 (Farhad, live screenshots — a
 * bracketed "[&hellip;]" showing up in excerpts site-wide, independent
 * of the one above): for any post with no manual excerpt set,
 * `get_the_excerpt()` generates one from the post content via WordPress
 * core's own `wp_trim_excerpt()`, which auto-truncates at 55 words
 * (the `excerpt_length` filter default) and bakes in its own
 * `' [&hellip;]'` marker (the `excerpt_more` filter default) *before*
 * this function ever runs `wp_trim_words()` on it. Whenever this
 * function's own `$num_words` is at or above that first, already-marked
 * 55-word cut (e.g. card.php's 90), the second `wp_trim_words()` call
 * here is a no-op and core's bracketed marker leaks straight through to
 * the page. Fixed by raising `excerpt_length` to a number no real post
 * body will ever reach while generating the excerpt, so core never
 * truncates (and never adds its own marker) — this function's own
 * `wp_trim_words()` call below is left as the single, only place
 * truncation and the ellipsis actually happen, for every post
 * regardless of whether it has a manual excerpt.
 *
 * @param int|WP_Post|null $post      Post ID/object. Defaults to the current post.
 * @param int              $num_words Word count to trim to, same meaning as wp_trim_words()'s own second argument.
 * @return string Plain-text trimmed excerpt (caller still escapes it, same as a raw get_the_excerpt() call would).
 */
function shola_trim_excerpt( $post = null, $num_words = 55 ) {
	add_filter( 'excerpt_length', 'shola_excerpt_length_passthrough', 999 );
	$excerpt = get_the_excerpt( $post );
	remove_filter( 'excerpt_length', 'shola_excerpt_length_passthrough', 999 );

	return wp_trim_words( $excerpt, $num_words, '…' );
}

/**
 * `excerpt_length` filter callback used only inside shola_trim_excerpt()
 * above — see that function's docblock for why. Not meant to be hooked
 * anywhere else.
 *
 * @return int
 */
function shola_excerpt_length_passthrough() {
	return 9999;
}

/**
 * Site-wide featured-image fallback (Phase 4.2, logged in
 * docs/CHANGELOG.md and CLAUDE.md 2026-08-06): drop-in replacement for
 * get_the_post_thumbnail() — same signature, same return type (an <img>
 * HTML string) — that falls back to assets/images/fallback.png when a
 * post has no featured image, instead of rendering an empty container.
 * Use this everywhere a featured image is pulled, in every template built
 * from here on (card grids, hero, single-post headers, archive listings,
 * etc.) — never call get_the_post_thumbnail() directly in a new template.
 *
 * @param int|WP_Post|null $post Post ID/object. Defaults to the current post.
 * @param string|int[]     $size Registered image size or [width, height].
 * @param string|array     $attr Extra <img> attributes, same as get_the_post_thumbnail().
 * @return string HTML img element, or empty string if $post can't be resolved.
 */
function shola_get_featured_image( $post = null, $size = 'post-thumbnail', $attr = array() ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}

	if ( has_post_thumbnail( $post ) ) {
		return get_the_post_thumbnail( $post, $size, $attr );
	}

	$attr = wp_parse_args(
		is_string( $attr ) ? wp_parse_args( $attr ) : $attr,
		array(
			'loading' => 'lazy',
			'alt'     => get_the_title( $post ),
			'class'   => 'shola-fallback-image',
		)
	);

	$attr_html = '';
	foreach ( $attr as $key => $value ) {
		$attr_html .= sprintf( ' %s="%s"', esc_attr( $key ), esc_attr( $value ) );
	}

	return sprintf(
		'<img src="%s"%s>',
		esc_url( get_theme_file_uri( 'assets/images/fallback.png' ) ),
		$attr_html
	);
}

/**
 * Topic terms cycle through fixed crimson-family shades in the v6 popup
 * menu (main.css §06, .menu-topic--c1..c7 — c7/Cinder Red added Phase C,
 * 2026-08-24, docs/CHANGELOG.md). Originally six terms/six shades
 * (economy=c1 ... science-and-art=c6, one-to-one); the Phase C topic
 * migration grew the vocabulary to nine terms without adding six new
 * shades, so this is now a many-to-one mapping in places (see the
 * in-array comments below for which topics share a shade and why).
 * Mapped here by slug rather than by term_id/position so it doesn't
 * depend on get_terms() ordering.
 *
 * @param string $slug Topic term slug.
 * @return string Modifier class, e.g. "menu-topic--c1".
 */
function shola_topic_color_class( $slug ) {
	$map = array(
		'economy'                          => 'menu-topic--c1',
		'world'                            => 'menu-topic--c2',
		'afghanistan'                      => 'menu-topic--c3',
		'women'                            => 'menu-topic--c4',
		'science-and-art'                  => 'menu-topic--c6',
		// Phase C topic migration (2026-08-24, docs/CHANGELOG.md): c5
		// was orphaned when its old owner, international-movement, was
		// deleted — reassigned here to politics rather than adding a
		// new shade. international-communist-movement gets the one new
		// shade approved (Cinder Red, c7). labor deliberately reuses
		// c1 (shared with economy — the other "material" topic, as
		// opposed to the movement/politics topics on the newer/
		// reassigned shades); color here is a secondary accent, not the
		// primary identifier (topic name text is), so this reuse is
		// low-risk. afghanistan-left-movement (0 posts) intentionally
		// left unmapped — falls back to c1 until it has content.
		'politics'                         => 'menu-topic--c5',
		'international-communist-movement' => 'menu-topic--c7',
		'labor'                            => 'menu-topic--c1',
	);
	return isset( $map[ $slug ] ) ? $map[ $slug ] : 'menu-topic--c1';
}

/**
 * Editor-controlled display order for the `topic` taxonomy terms, read from
 * the real `menu_topics` nav menu (Appearance → Menus) that
 * `shola_maybe_seed_nav_menus()` (inc/setup.php) creates and seeds with
 * today's v6 default order on first run. Until 2026-08-08 this returned a
 * hardcoded array — found by Farhad to silently fail the IA doc's "staff
 * can add a topic without a developer" requirement, since a newly added
 * term was never in the fixed array. get_terms()'s default orderby is
 * alphabetical by name, which doesn't match the intended editorial order,
 * so a real ordered menu is the source of truth now instead. The hardcoded
 * array is kept as a last-resort fallback only (menu not yet seeded/
 * assigned — shouldn't normally happen post-seeding).
 *
 * @return string[] Topic slugs, in display order.
 */
function shola_get_topic_slugs_ordered() {
	$slugs = shola_get_ordered_term_slugs_from_menu( 'menu_topics', 'topic' );
	if ( $slugs ) {
		return $slugs;
	}
	// Phase C topic migration (2026-08-24, docs/CHANGELOG.md): nine
	// terms, client-specified order — was six (economy, world,
	// afghanistan, women, international-movement, science-and-art).
	return array( 'world', 'afghanistan', 'labor', 'women', 'politics', 'economy', 'science-and-art', 'international-communist-movement', 'afghanistan-left-movement' );
}

/**
 * Counts published posts of one type tagged with a term, in one
 * language — $term->count mixes both languages together, which is wrong.
 *
 * @param \WP_Term $term      Term to count posts for.
 * @param string   $lang      'fa' or 'en'.
 * @param string   $post_type Post type to count. Default 'post'.
 * @return int
 */
function shola_get_term_post_count( $term, $lang, $post_type = 'post' ) {
	$query = new WP_Query(
		array(
			'post_type'      => $post_type,
			'post_status'    => 'publish',
			'fields'         => 'ids',
			'posts_per_page' => 1,
			'no_found_rows'  => false,
			'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- small, fixed-vocabulary taxonomy, not a scale concern.
				array(
					'taxonomy' => $term->taxonomy,
					'field'    => 'term_id',
					'terms'    => $term->term_id,
				),
			),
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- small per-type post counts, same as every other meta_query already in this codebase.
				array(
					'key'   => 'shcore_language',
					'value' => ( 'en' === $lang ) ? 'en' : 'fa',
				),
			),
		)
	);
	return $query->found_posts;
}

/**
 * Editor-controlled display order for the `publication` taxonomy terms,
 * read from the real `menu_publications` nav menu. See
 * shola_get_topic_slugs_ordered() docblock for the full history — same
 * mechanism, same fix, applied to the second of the two taxonomies that had
 * this problem.
 *
 * @return string[] Publication slugs, in display order.
 */
function shola_get_publication_slugs_ordered() {
	$slugs = shola_get_ordered_term_slugs_from_menu( 'menu_publications', 'publication' );
	if ( $slugs ) {
		return $slugs;
	}
	return array( 'shola-jawid', 'a-world-to-win' );
}

/**
 * Shared helper: resolves a registered nav menu location to the ordered
 * list of term slugs for one taxonomy, from whichever of that taxonomy's
 * terms are present as menu items at that location. Non-matching item
 * types (custom links, other taxonomies/post types an editor might
 * mistakenly add) are skipped rather than erroring, since this only feeds
 * display order — a stray item type just doesn't contribute a slug.
 *
 * Skips a term whose "نمایش در" visibility setting excludes the
 * current page's language (english-version/10-category-term-visibility/
 * 00-plan.md) — this is the one place that check needs adding for this
 * helper's own two callers, since `get_term()` here never goes through
 * `get_terms()`, where `Category_Manager`'s own filter already handles
 * it for every other listing.
 *
 * @param string $location Registered nav menu location (see
 *                          register_nav_menus() in inc/setup.php).
 * @param string $taxonomy  Taxonomy slug to filter menu items by.
 * @return string[] Term slugs in menu order; empty array if no menu is
 *                   assigned to the location, or it has no matching items.
 */
function shola_get_ordered_term_slugs_from_menu( $location, $taxonomy ) {
	$menu_locations = get_nav_menu_locations();
	if ( empty( $menu_locations[ $location ] ) ) {
		return array();
	}

	$menu_items = wp_get_nav_menu_items( $menu_locations[ $location ] );
	if ( ! $menu_items ) {
		return array();
	}

	$lang = \SholaCore\Language::current();

	$slugs = array();
	foreach ( $menu_items as $item ) {
		if ( 'taxonomy' !== $item->type || $taxonomy !== $item->object ) {
			continue;
		}
		$term = get_term( $item->object_id, $taxonomy );
		if ( ! $term || is_wp_error( $term ) ) {
			continue;
		}
		if ( class_exists( '\SholaCore\Category_Manager' ) && ! \SholaCore\Category_Manager::term_matches_language( $term, $lang ) ) {
			continue;
		}
		$slugs[] = $term->slug;
	}
	return $slugs;
}

/**
 * Which of the two publication terms is "current" vs. "former" — a fixed
 * editorial fact from the IA doc (PUB-SJ current, PUB-WW former), not
 * something derivable from taxonomy data alone.
 *
 * @param string $slug Publication term slug.
 * @return string
 */
function shola_publication_status_label( $slug ) {
	return 'shola-jawid' === $slug ? __( 'جاری', 'shola-jawid' ) : __( 'آرشیوی', 'shola-jawid' );
}

/**
 * Resolves an issue's display title — one shared source of truth, added
 * 2026-10-01 (spec-audit gap B7), for every template that shows an
 * `issue` post's title. Priority: the optional `shcore_issue_custom_title`
 * field (shola-core) if an editor filled it in; otherwise the existing
 * "شمارهٔ N" synthesis from `shcore_issue_number`; otherwise the post's own
 * native title (an issue with neither field set, before this field
 * existed). Centralizing this stops the custom title from appearing in
 * some templates (single-issue.php's H1) but not others (the issue-card
 * grid, taxonomy-publication.php's "current issue" panel) depending on
 * which one happened to call get_the_title() directly vs. synthesize its
 * own "شمارهٔ N" string.
 *
 * @param \WP_Post|int $issue Issue post object or ID.
 * @return string
 */
function shola_get_issue_display_title( $issue ) {
	$issue = get_post( $issue );
	if ( ! $issue ) {
		return '';
	}

	$custom_title = get_post_meta( $issue->ID, 'shcore_issue_custom_title', true );
	if ( $custom_title ) {
		return $custom_title;
	}

	$number = get_post_meta( $issue->ID, 'shcore_issue_number', true );
	return $number
		? sprintf( /* translators: %s: issue number. */ __( 'شمارهٔ %s', 'shola-jawid' ), shola_to_persian_digits( $number ) )
		: get_the_title( $issue );
}

/**
 * Shared subsection list for اسناد حزب's collection-style subsectioning —
 * added 2026-09-24, per the client's request to bring اسناد حزب to parity
 * with کتابخانه's own collection tiles/nav (page-library.php,
 * taxonomy-collection.php). Used by both page-party-documents.php (landing
 * tile block) and taxonomy-party_document_category.php (cross-subsection
 * nav strip) so the list is built in exactly one place.
 *
 * Deliberately built via `get_terms()` (`hide_empty => false`, so a
 * brand-new, still-empty term shows up immediately), NOT a hardcoded slug
 * array — unlike کتابخانه's own `$collection_slugs` arrays in
 * page-library.php/taxonomy-collection.php, which was found during this
 * feature's planning to silently require a code change for any new
 * `collection` term to ever appear. That gap is not replicated here: every
 * real `party_document_category` term surfaces automatically the moment
 * staff create it in wp-admin.
 *
 * Every item is a real, wp-admin-manageable term. This taxonomy's
 * سیستم‌وار «دسته‌بندی‌نشده» fallback term (Category_Manager, shola-core)
 * is deliberately excluded outright, not just sorted last — Farhad
 * relayed the client's explicit correction (2026-09-24, the very next
 * round after this feature first shipped) that this term must not exist
 * for اسناد حزب at all, front end or back end: it had no delete option in
 * wp-admin (by Category_Manager's own by-design protection) and "there
 * should not be any category for this as it is not required".
 * `party_document_category` is now listed in
 * Category_Manager::NO_UNCATEGORIZED_FALLBACK, which stops the term from
 * ever being (re)created — this exclusion here is belt-and-suspenders in
 * case a stray one ever lingers, not the primary fix.
 *
 * An even earlier version of this feature built a separate
 * `pd_cat=none`/tax-query-NOT-EXISTS pseudo-bucket for "nothing existing
 * should go invisible for lack of a category" before either of the above
 * was tried — also removed. An اسناد حزب entry with no category is simply
 * an entry with no category, an ordinary state page-party-documents.php's
 * own flat listing already handles (it was never filtered by category).
 *
 * Remaining terms are sorted by the `shcore_term_order` term meta
 * (Category_Manager) — same `usort()` pattern already used by
 * taxonomy-publication.php for دوره tiles, since WordPress's own term
 * order for a custom taxonomy isn't guaranteed to match staff's intended
 * display order, and this taxonomy has the same "ترتیب" admin field.
 *
 * @return array[] Each item: array( 'term' => WP_Term, 'name' => string,
 *                  'link' => string, 'count' => int ).
 */
function shola_get_party_document_subsections() {
	$terms = get_terms(
		array(
			'taxonomy'   => 'party_document_category',
			'hide_empty' => false,
		)
	);
	if ( is_wp_error( $terms ) || ! $terms ) {
		return array();
	}

	$uncategorized_id = class_exists( '\SholaCore\Category_Manager' )
		? \SholaCore\Category_Manager::get_uncategorized_term_id( 'party_document_category' )
		: 0;

	$ordinary = array();
	foreach ( $terms as $term ) {
		if ( $uncategorized_id && $uncategorized_id === (int) $term->term_id ) {
			continue;
		}
		$ordinary[] = $term;
	}

	usort(
		$ordinary,
		function ( $a, $b ) {
			$order_a = get_term_meta( $a->term_id, 'shcore_term_order', true );
			$order_b = get_term_meta( $b->term_id, 'shcore_term_order', true );
			$order_a = ( '' === $order_a ) ? PHP_INT_MAX : (int) $order_a;
			$order_b = ( '' === $order_b ) ? PHP_INT_MAX : (int) $order_b;
			return $order_a <=> $order_b;
		}
	);

	// Language-aware name/link/count, not the raw Persian-only values.
	$lang  = \SholaCore\Language::current();
	$items = array();
	foreach ( $ordinary as $term ) {
		$link    = shola_build_term_link_for_lang( $term, $lang );
		$items[] = array(
			'term'  => $term,
			'name'  => shola_get_term_label( $term, $lang ),
			'link'  => $link ? $link : get_term_link( $term ),
			'count' => shola_get_term_post_count( $term, $lang, 'party_document' ),
		);
	}

	return $items;
}

/**
 * کتابخانه's collection list — added 2026-10-01 (spec-audit gap B9),
 * same shared-helper pattern as shola_get_party_document_subsections()
 * right above (which this project's own 2026-09-24 docblock already
 * flagged کتابخانه's `$collection_slugs` hardcoded arrays in
 * page-library.php/taxonomy-collection.php as needing — never
 * actually done at the time). A real `get_terms()` query, not a
 * hardcoded slug list, so a new `collection` term created in wp-admin
 * appears here automatically.
 *
 * Fixing this surfaced a real, already-live bug: the old hardcoded list
 * included `party-documents`, a slug with no matching term — اسناد حزب
 * was split out into its own CPT/taxonomy (`party_document`/
 * `party_document_category`) at some point, and کتابخانه's hardcoded
 * list was never updated. `get_term_by()` silently returned false for
 * it and the loop skipped it, so the public site was already only ever
 * showing 3 collection tiles, not 4 — this fix doesn't change that
 * (it still only returns the 3 real terms), it just stops silently
 * depending on a slug happening to not exist.
 *
 * Same `hide_empty => false` / uncategorized-exclusion / shcore_term_order
 * sort as the party-document helper, for the same reasons.
 *
 * @return \WP_Term[]
 */
function shola_get_library_collections() {
	$terms = get_terms(
		array(
			'taxonomy'   => 'collection',
			'hide_empty' => false,
		)
	);
	if ( is_wp_error( $terms ) || ! $terms ) {
		return array();
	}

	$uncategorized_id = class_exists( '\SholaCore\Category_Manager' )
		? \SholaCore\Category_Manager::get_uncategorized_term_id( 'collection' )
		: 0;

	$ordinary = array();
	foreach ( $terms as $term ) {
		if ( $uncategorized_id && $uncategorized_id === (int) $term->term_id ) {
			continue;
		}
		$ordinary[] = $term;
	}

	usort(
		$ordinary,
		function ( $a, $b ) {
			$order_a = get_term_meta( $a->term_id, 'shcore_term_order', true );
			$order_b = get_term_meta( $b->term_id, 'shcore_term_order', true );
			$order_a = ( '' === $order_a ) ? PHP_INT_MAX : (int) $order_a;
			$order_b = ( '' === $order_b ) ? PHP_INT_MAX : (int) $order_b;
			return $order_a <=> $order_b;
		}
	);

	return $ordinary;
}

/**
 * Fixed Latin brand-code used in the masthead runner's mono/lang="en"
 * context ("SHOLA JAWID · شماره ۳۲ · سرطان ۱۴۰۵" in v6) — a running-head
 * mark, not a translation of the site name (`get_bloginfo('name')`
 * already supplies the actual Persian nameplate text elsewhere in
 * header.php). Not wrapped in __() — like "SJ-32" in
 * taxonomy-publication.php, this is a fixed ASCII brand code, not
 * translatable UI copy. Filterable so it isn't hardcoded in more than one
 * place if it's ever needed elsewhere.
 *
 * @return string
 */
function shola_get_masthead_code() {
	return apply_filters( 'shola_masthead_code', 'SHOLA JAWID' );
}

/**
 * Masthead runner text — weekday + today's real date. Changed
 * 2026-09-03 (Farhad's explicit choice, offered after he reported the
 * masthead date looking "stuck" on production): previously this showed
 * the *latest published issue's* date (a print-newspaper "edition date"
 * convention, added 2026-08-12/2026-08-24 per that era's own client
 * review — see docs/CHANGELOG.md), which only ever advanced when a new
 * شماره was published, not daily. On local it looked like a live clock
 * purely by coincidence (test issues kept getting created with today's
 * date); on production, where the last real issue was published days
 * earlier, it correctly stayed frozen at that date — not a bug, just
 * not the behavior Farhad decided he wants going forward. Now uses
 * wp_date() (today, in the site's configured timezone) unconditionally
 * — no longer tied to `issue` content at all, so it always has
 * something to show, unlike the old "empty when no issue exists yet"
 * fallback.
 *
 * wp_date() here is what actually renders the Jalali date via the
 * Persian Calendar plugin + shola_convert_jalali_months_to_dari() —
 * both hook `wp_date` already (inc/template-tags.php, confirmed by
 * reading that filter list before changing this, not assumed still
 * covered after switching away from get_the_date()). The explicit
 * 'l j F Y' format (rather than the site's date_format option used
 * elsewhere) is unchanged from before and still deliberately scoped to
 * only this one call site — see the prior version of this docblock
 * (git history) for why the weekday needed a dedicated format string
 * here instead of a site-wide date_format change.
 *
 * @return string
 */
function shola_get_masthead_runner() {
	return wp_date( 'l j F Y' );
}

/**
 * REST endpoint returning `shola_get_masthead_runner()`'s current value
 * as JSON — added 2026-09-15 after the live site (now on Hostinger,
 * full-page cache via LiteSpeed + their CDN) was found serving a
 * masthead date frozen at whatever moment a given page was last cached,
 * a full calendar day stale on some pages while others (cached more
 * recently) showed the correct one. `shola_get_masthead_runner()`
 * itself was never the bug — it already computes "today" fresh on
 * every PHP execution — but a cached page's HTML is static once
 * written, so no amount of "fresh" server-side logic helps once the
 * response itself is being replayed from cache instead of re-executed.
 * `assets/js/main.js` fetches this endpoint client-side after page
 * load and overwrites the server-rendered (and therefore potentially
 * stale-if-cached) `.mast-runner`/`.mast-runner--inline` text with
 * whatever this call returns — a plain REST GET response, which page-
 * caching layers don't treat as a cacheable front-end page the way
 * they do the HTML document itself, so it always re-executes PHP and
 * returns the real current date regardless of how stale the page
 * around it is. `nocache_headers()` on the response is extra insurance
 * against that assumption specifically, not decorative: if a host or
 * plugin were ever configured aggressively enough to cache `/wp-json/`
 * responses too, this stops that from silently reintroducing the same
 * bug for the one endpoint that must never be cached.
 * Public and unauthenticated deliberately — this is today's date, not
 * anything sensitive or user-specific, so no nonce/permission check
 * adds real protection here, only friction.
 *
 * `?lang=en` added 2026-11-27: a bare REST request carries no /en/ URL
 * prefix, so without this the endpoint always computed the date in the
 * site's default (Persian) locale — the English masthead was showing a
 * correct Gregorian date on first paint, then this client-side refresh
 * silently replaced it with the Jalali one a moment later. The actual
 * locale switch for this param happens early, in SholaCore\Language::
 * maybe_switch_locale_for_english_request() (plugins_loaded priority 1)
 * — same function and timing the /en/ page case already uses, and for
 * the same reason: Persian Calendar's own Jalali-conversion gate decides
 * once, early in the request, so switching locale from inside this
 * callback (which runs much later) was too late — found live, not
 * assumed, when an earlier version of this fix still returned the
 * Jalali date.
 *
 * @return void
 */
function shola_register_masthead_date_route() {
	register_rest_route(
		'shola/v1',
		'/masthead-date',
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => function () {
				nocache_headers();
				return array( 'date' => shola_get_masthead_runner() );
			},
		)
	);
}
add_action( 'rest_api_init', 'shola_register_masthead_date_route' );

/**
 * Which masthead_section layout header.php should render — same active-
 * flag lookup as front-page.php does for hero_section. Falls back to
 * 'default' (today's header) if no entry is active yet, or the CPT is
 * empty, so a missing/misconfigured plugin state never breaks the
 * header on every single page.
 *
 * @return string
 */
function shola_get_active_masthead_layout() {
	$active_query = new WP_Query(
		array(
			'post_type'      => 'masthead_section',
			'posts_per_page' => 1,
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- single boolean flag, tiny post type, admin-managed.
				array(
					'key'   => 'shcore_masthead_active',
					'value' => '1',
				),
			),
		)
	);

	if ( ! $active_query->have_posts() ) {
		return 'default';
	}

	$layout = get_post_meta( $active_query->posts[0]->ID, 'shcore_masthead_layout', true );
	return $layout ? $layout : 'default';
}

/**
 * Fallback for the `menu_sections` nav location, matching v6's
 * hardcoded defaults (_menu.html) — used until an admin builds a real
 * menu under Appearance → Menus for pages that don't exist yet (Phase
 * 4.2). Same visual result, real <nav>-compatible markup.
 *
 * @return void
 */
function shola_fallback_menu_sections() {
	?>
	<ul class="menu-list">
		<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'صفحهٔ اصلی', 'shola-jawid' ); ?></a></li>
		<li><a href="<?php echo esc_url( home_url( '/publications/' ) ); ?>"><?php esc_html_e( 'نشرات', 'shola-jawid' ); ?></a></li>
		<li><a href="<?php echo esc_url( home_url( '/library/' ) ); ?>"><?php esc_html_e( 'کتابخانه', 'shola-jawid' ); ?></a></li>
		<li><a href="<?php echo esc_url( home_url( '/topics/' ) ); ?>"><?php esc_html_e( 'همهٔ موضوعات', 'shola-jawid' ); ?></a></li>
	</ul>
	<?php
}

/**
 * Fallback for the `menu_more` nav location, matching v6's defaults.
 *
 * @return void
 */
function shola_fallback_menu_more() {
	?>
	<ul class="menu-list menu-list-small">
		<li><a href="<?php echo esc_url( home_url( '/announcements/' ) ); ?>"><?php esc_html_e( 'اطلاعیه‌ها', 'shola-jawid' ); ?></a></li>
		<li><a href="<?php echo esc_url( home_url( '/about/' ) ); ?>"><?php esc_html_e( 'دربارهٔ ما', 'shola-jawid' ); ?></a></li>
		<li><a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php esc_html_e( 'ارتباط با حزب', 'shola-jawid' ); ?></a></li>
		<li><a href="<?php echo esc_url( home_url( '/search/' ) ); ?>"><?php esc_html_e( 'جست‌وجو در آرشیو', 'shola-jawid' ); ?></a></li>
	</ul>
	<?php
}

/**
 * Fallback for the `footer_topics` nav location — v6's footer shows a
 * curated 3-of-6 topic subset (economy, afghanistan, women), not all six,
 * plus an "all topics" link. Real term links once the taxonomy exists
 * (Phase 3.2, already live), same curated subset as v6 until an editor
 * chooses to customize it via Appearance → Menus.
 *
 * @return void
 */
function shola_fallback_footer_topics() {
	$lang  = \SholaCore\Language::current();
	$slugs = array( 'economy', 'afghanistan', 'women' );
	echo '<ul>';
	foreach ( $slugs as $slug ) {
		$term = get_term_by( 'slug', $slug, 'topic' );
		if ( $term ) {
			$link = shola_build_term_link_for_lang( $term, $lang );
			printf( '<li><a href="%s">%s</a></li>', esc_url( $link ? $link : get_term_link( $term ) ), esc_html( shola_get_term_label( $term, $lang ) ) );
		}
	}
	$all_topics_url   = ( 'en' === $lang ) ? home_url( '/en/topics/' ) : home_url( '/topics/' );
	$all_topics_label = ( 'en' === $lang ) ? 'All Topics' : __( 'همهٔ موضوعات', 'shola-jawid' );
	printf( '<li><a href="%s">%s</a></li>', esc_url( $all_topics_url ), esc_html( $all_topics_label ) );
	echo '</ul>';
}

/**
 * Fallback for the `footer_site` nav location, matching v6's defaults.
 * Language-aware via the same quick-nav items the masthead itself uses.
 *
 * @return void
 */
function shola_fallback_footer_site() {
	$quick_nav = shola_get_masthead_quick_nav_items();
	?>
	<ul>
		<li><a href="<?php echo esc_url( $quick_nav['library']['url'] ); ?>"><?php echo esc_html( $quick_nav['library']['label'] ); ?></a></li>
		<li><a href="<?php echo esc_url( $quick_nav['announcements']['url'] ); ?>"><?php echo esc_html( $quick_nav['announcements']['label'] ); ?></a></li>
		<li><a href="<?php echo esc_url( $quick_nav['about']['url'] ); ?>"><?php echo esc_html( $quick_nav['about']['label'] ); ?></a></li>
		<li><a href="<?php echo esc_url( $quick_nav['contact']['url'] ); ?>"><?php echo esc_html( 'en' === \SholaCore\Language::current() ? $quick_nav['contact']['label'] : __( 'ارتباط با حزب', 'shola-jawid' ) ); ?></a></li>
	</ul>
	<?php
}

/**
 * Social-link icon rows shared by footer.php and header.php's popup menu
 * (same icon set, same order, previously hardcoded `href="#"` in both
 * places independently — found by Farhad, 2026-08-08). Platform URLs
 * come from the shola-core settings screen (Settings → شبکه‌های
 * اجتماعی) — expanded 2026-08-08 from 2 platforms (Telegram, X) to the
 * fixed 11-platform list `Social_Links_Settings::get_platforms()`
 * defines. RSS is never a setting — it's the site's own feed, always
 * correct via get_feed_link(), not something an editor should type in.
 * A platform is omitted entirely (not rendered) when its URL is empty,
 * per Farhad's explicit call: a missing icon reads as "not used," which
 * is more honest than a dead `#` link — this applies uniformly to all
 * 11 platforms, enforced once in the `array_filter()` below rather than
 * per-platform, so it can't silently stop applying to a subset.
 *
 * Icon paths are hand-drawn simplified single-color glyphs (not brand-
 * official SVG exports), matching the visual weight/style already
 * established for Telegram/X/RSS. Telegram/X/Facebook/WhatsApp are
 * reused verbatim from single.php's share-menu icons (built earlier,
 * same style) rather than redrawn.
 *
 * Guarded per CLAUDE.md §2: the theme must not fatal-error if shola-core
 * is inactive — degrades to every platform except RSS omitted (RSS
 * doesn't depend on the plugin at all).
 *
 * @return array<int, array{key: string, label: string, url: string, icon: string}>
 */
function shola_get_social_links() {
	$urls = array();
	if ( class_exists( '\SholaCore\Social_Links_Settings' ) ) {
		$urls = \SholaCore\Social_Links_Settings::get_links();
	}

	$icons = array(
		'telegram'  => '<path d="M21.9 4.6 18.8 19c-.2 1-.8 1.2-1.7.8l-4.6-3.4-2.2 2.1c-.3.3-.5.5-.9.5l.3-4.6L18 6.9c.4-.3-.1-.5-.5-.2L7 13.2l-4.4-1.4c-1-.3-1-1 .2-1.4L20.6 3.2c.8-.3 1.5.2 1.3 1.4Z"/>',
		'x'         => '<path d="M17.8 3h3l-6.7 7.7L22 21h-6.2l-4.8-6.3L5.4 21h-3l7.2-8.2L2 3h6.3l4.4 5.8L17.8 3Zm-1.1 16.2h1.7L7.3 4.7H5.5l11.2 14.5Z"/>',
		'facebook'  => '<path d="M22 12a10 10 0 1 0-11.5 9.95v-7.04H7.9V12h2.6V9.8c0-2.6 1.55-4 3.9-4 1.1 0 2.3.2 2.3.2v2.5h-1.3c-1.3 0-1.7.8-1.7 1.6V12h2.9l-.5 2.9h-2.4v7.04A10 10 0 0 0 22 12Z"/>',
		'instagram' => '<path fill-rule="evenodd" d="M7 3h10a4 4 0 0 1 4 4v10a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V7a4 4 0 0 1 4-4Zm0 2a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H7Zm5 3a4 4 0 1 1 0 8 4 4 0 0 1 0-8Zm0 2a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm4.8-3.3a1 1 0 1 1 0 2 1 1 0 0 1 0-2Z"/>',
		'whatsapp'  => '<path d="M12 2a10 10 0 0 0-8.5 15.2L2 22l4.9-1.3A10 10 0 1 0 12 2Zm5.8 14.2c-.2.6-1.3 1.2-1.8 1.3-.5.1-1 .1-1.7-.1-.4-.1-.9-.3-1.6-.6-2.8-1.2-4.6-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.9s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 1.9c.1.2.1.3 0 .5l-.3.5-.4.4c-.1.1-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1 2.1 1.4 2.4 1.5.3.1.4.1.6-.1l.7-.8c.2-.3.4-.2.7-.1l1.7.8c.2.1.4.2.5.3.1.2.1.9-.1 1.5Z"/>',
		'youtube'   => '<path fill-rule="evenodd" d="M4 7a3 3 0 0 1 3-3h10a3 3 0 0 1 3 3v10a3 3 0 0 1-3 3H7a3 3 0 0 1-3-3V7Zm2 0v10h12V7H6Zm4.5 2.3 5 2.7-5 2.7V9.3Z"/>',
		'linkedin'  => '<path fill-rule="evenodd" d="M4 3h16a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1Zm1 2v14h14V5H5Zm2.2 2a1.4 1.4 0 1 1 0 2.8 1.4 1.4 0 0 1 0-2.8ZM6.4 10.8h1.8V18H6.4v-7.2Zm4 0h1.7v1a2.6 2.6 0 0 1 2.2-1.2c1.6 0 2.7 1 2.7 3.1V18h-1.8v-3.8c0-1-.4-1.7-1.4-1.7-.8 0-1.4.6-1.6 1.1-.1.2-.1.4-.1.7V18h-1.8v-7.2Z"/>',
		'tiktok'    => '<path d="M14 3h2.1c.2 1.6 1.4 2.8 3 3v2.1c-1.1 0-2.1-.3-3-.9v6.3a4.5 4.5 0 1 1-4.5-4.5c.2 0 .3 0 .5 0v2.2a2.3 2.3 0 1 0 2 2.3V3Z"/>',
		'threads'   => '<path fill-rule="evenodd" d="M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18Zm0 2a7 7 0 1 1 0 14 7 7 0 0 1 0-14Zm2.4 3.4c1 .6 1.6 1.7 1.6 3 0 2.1-1.6 3.6-3.9 3.6-1.6 0-2.9-.7-3.6-1.9l1.5-1c.4.8 1.2 1.3 2.1 1.3 1.1 0 1.9-.6 1.9-1.7 0-1-.7-1.6-1.9-1.6h-.8V8.9h.7c1 0 1.6-.5 1.6-1.3 0-.8-.7-1.3-1.6-1.3-.9 0-1.5.4-1.9 1.1l-1.5-.9c.6-1.1 1.9-1.7 3.4-1.7 2 0 3.3 1.1 3.3 2.7 0 1-.5 1.7-1.4 2.2Z"/>',
		'signal'    => '<path fill-rule="evenodd" d="M12 3C6.5 3 2 6.9 2 11.5c0 2.4 1.1 4.5 3 6-.2 1.1-.7 2.3-1.5 3.2 1.5.1 3-.4 4.2-1.3 1.3.5 2.8.8 4.3.8 5.5 0 10-3.8 10-8.5S17.5 3 12 3Zm0 2c4.4 0 8 2.9 8 6.5S16.4 18 12 18c-1.3 0-2.6-.3-3.7-.8l-.6-.3-.6.4c-.4.3-.8.5-1.3.7.3-.6.5-1.3.6-2l.1-.8-.6-.5C4.6 13.8 4 12.7 4 11.5 4 7.9 7.6 5 12 5Z"/>',
		'mastodon'  => '<path fill-rule="evenodd" d="M6 4h12a3 3 0 0 1 3 3v7a3 3 0 0 1-3 3h-5l-3 4v-4H6a3 3 0 0 1-3-3V7a3 3 0 0 1 3-3Zm0 2a1 1 0 0 0-1 1v7a1 1 0 0 0 1 1h5v2l1.5-2H18a1 1 0 0 0 1-1V7a1 1 0 0 0-1-1H6Z"/>',
	);

	$platforms = class_exists( '\SholaCore\Social_Links_Settings' )
		? \SholaCore\Social_Links_Settings::get_platforms()
		: array(
			'telegram' => __( 'تلگرام', 'shola-jawid' ),
			'x'        => __( 'ایکس', 'shola-jawid' ),
		);

	$all = array();
	foreach ( $platforms as $key => $label ) {
		$all[ $key ] = array(
			'key'   => $key,
			'label' => $label,
			'url'   => isset( $urls[ $key ] ) ? $urls[ $key ] : '',
			'icon'  => isset( $icons[ $key ] ) ? $icons[ $key ] : '',
		);
	}

	$all['rss'] = array(
		'key'   => 'rss',
		'label' => __( 'خوراک RSS', 'shola-jawid' ),
		'url'   => get_feed_link(),
		'icon'  => '<path d="M4 4a16 16 0 0 1 16 16h-3A13 13 0 0 0 4 7V4Zm0 6a10 10 0 0 1 10 10h-3a7 7 0 0 0-7-7v-3Zm2 6a2 2 0 1 1 0 4 2 2 0 0 1 0-4Z"/>',
	);

	$with_url = array_filter(
		$all,
		static function ( $item ) {
			return ! empty( $item['url'] );
		}
	);

	return array_values( $with_url );
}

/**
 * Reads one CMS-editable UI label (تازه‌ترین, موضوعات, etc.) — see
 * SholaCore\Label_Settings::get_defaults() for the full key list and
 * where each one renders. Guarded per CLAUDE.md §2: the theme must not
 * fatal-error if shola-core is inactive, so it carries its own inline
 * copy of the same defaults (kept translatable via `__()` under the
 * `shola-jawid` text-domain) rather than depending on the plugin class
 * existing — same pattern as shola_get_social_links()'s platform-name
 * fallback above. An unrecognized key returns an empty string rather
 * than warning, since every call site here passes a literal key it
 * controls, not user input.
 *
 * @param string $key One of Label_Settings::get_defaults()'s keys.
 * @return string
 */
function shola_get_label( $key ) {
	if ( class_exists( '\SholaCore\Label_Settings' ) ) {
		return \SholaCore\Label_Settings::get_label( $key );
	}

	$fallback_defaults = array(
		'home_articles_section_aria'    => __( 'تازه‌ها مقالات', 'shola-jawid' ),
		'home_latest_heading'           => __( 'تازه‌ها', 'shola-jawid' ),
		'home_topics_link_more'         => __( 'همهٔ موضوعات', 'shola-jawid' ),
		'home_topics_section_heading'   => __( 'همهٔ موضوعات', 'shola-jawid' ),
		'latest_documents_heading'      => __( 'تازه‌ترین اسناد', 'shola-jawid' ),
		'home_latest_documents_heading' => __( 'اسناد حزب', 'shola-jawid' ),
		'home_reports_heading'          => __( 'گزارش', 'shola-jawid' ),
		'nav_topics_label'              => __( 'موضوعات', 'shola-jawid' ),
		'nav_more_label'                => __( 'بیشتر', 'shola-jawid' ),
		'breadcrumb_topics_label'       => __( 'موضوعات', 'shola-jawid' ),
		'topic_tab_latest'              => __( 'تازه‌ها', 'shola-jawid' ),
		'topic_tab_most_read'           => __( 'پرخواننده‌ترین', 'shola-jawid' ),
		'topics_page_title'             => __( 'موضوعات', 'shola-jawid' ),
	);

	return isset( $fallback_defaults[ $key ] ) ? $fallback_defaults[ $key ] : '';
}

/**
 * "۳۲ ISSUES · ۲۰۱۸–۲۰۲۶" style meta line for a publication term
 * (page-publications.php, and taxonomy-publication.php's دوره/period leaf
 * view since 2026-09-02) — computed from real published `issue` posts
 * tagged with that term, not fabricated. Purely term_id-based, so it
 * works the same whether `$term` is a top-level publication or one of
 * its دوره children. Returns an empty string if the term has no issues
 * yet (nothing to show, not "0 issues").
 *
 * @param WP_Term $term Publication term (top-level or a دوره child).
 * @return string
 */
function shola_get_publication_meta_line( $term ) {
	$issues = get_posts(
		\SholaCore\Language::add_language_filter(
			array(
				'post_type'      => 'issue',
				'posts_per_page' => -1,
				'post_status'    => 'publish',
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- small, fixed-vocabulary taxonomy, not a scale concern.
					array(
						'taxonomy' => 'publication',
						'field'    => 'term_id',
						'terms'    => $term->term_id,
					),
				),
			)
		)
	);

	if ( ! $issues ) {
		return '';
	}

	$years = array();
	foreach ( $issues as $issue ) {
		// Already request-aware via is_rtl() — returns Gregorian on English pages despite its name.
		$years[] = shola_get_jalali_year( $issue );
	}
	sort( $years );

	// Persian doesn't inflect for count, so one string covers both ۱ and ۳۲.
	if ( 'en' === \SholaCore\Language::current() ) {
		$year_range = ( end( $years ) === $years[0] )
			? (string) $years[0]
			: $years[0] . '–' . end( $years );
		/* translators: 1: issue count, 2: year or year range. */
		return sprintf( _n( '%1$s issue · %2$s', '%1$s issues · %2$s', count( $issues ), 'shola-jawid' ), number_format_i18n( count( $issues ) ), $year_range );
	}

	$year_range = ( end( $years ) === $years[0] )
		? shola_to_persian_digits( $years[0] )
		: shola_to_persian_digits( $years[0] ) . '–' . shola_to_persian_digits( end( $years ) );

	return sprintf(
		/* translators: 1: issue count (Persian digits), 2: year or year range. */
		__( '%1$s شماره · %2$s', 'shola-jawid' ),
		shola_to_persian_digits( count( $issues ) ),
		$year_range
	);
}

/**
 * "سردبیر مسئول" credit shown on single.php — a fixed masthead-level
 * role (same person named on page-about.php's هیئت تحریریه section),
 * not a per-article value, so this is a filterable constant like
 * shola_get_masthead_code() rather than a new post-meta field.
 *
 * @return string
 */
function shola_get_managing_editor() {
	return apply_filters( 'shola_managing_editor', __( 'م. صالح', 'shola-jawid' ) );
}

/**
 * Word count + estimated reading time for single.php's sidebar
 * ("۳٬۴۰۰ واژه · ۱۲ دقیقه خواندن" in v6). Computed from post_content
 * rather than stored as meta, so it can never go stale after an edit.
 * 250 words/minute is a standard editorial reading-speed baseline —
 * not measured against this specific audience, a reasonable default
 * like issue-card.php's month+year date simplification.
 *
 * @param WP_Post|null $post Post object. Defaults to the global $post.
 * @return array{words: int, minutes: int}
 */
function shola_get_reading_stats( $post = null ) {
	$post = $post ? $post : get_post();

	$text  = wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
	$words = preg_split( '/\s+/u', trim( $text ), -1, PREG_SPLIT_NO_EMPTY );
	$count = $words ? count( $words ) : 0;

	return array(
		'words'   => $count,
		'minutes' => max( 1, (int) ceil( $count / 250 ) ),
	);
}

/**
 * Wraps every case-insensitive occurrence of the search query in a <mark>,
 * matching body-search.html's highlighted result titles. Takes and returns
 * already-escaped HTML (the caller passes esc_html()'d text) so the <mark>
 * tags themselves aren't escaped away; $query is escaped internally before
 * use, but must not itself already be HTML.
 *
 * @param string $escaped_text Already-esc_html()'d text to search within.
 * @param string $query        Raw (unescaped) search query.
 * @return string HTML with matches wrapped in <mark>, safe to echo directly.
 */
function shola_highlight_search_term( $escaped_text, $query ) {
	$query = trim( (string) $query );

	if ( '' === $query ) {
		return $escaped_text;
	}

	$pattern = '/' . preg_quote( esc_html( $query ), '/' ) . '/iu';

	$highlighted = preg_replace( $pattern, '<mark>$0</mark>', $escaped_text );

	return null === $highlighted ? $escaped_text : $highlighted;
}

/**
 * Which of a post's (possibly several) `topic` terms to show as *the*
 * topic — breadcrumb, card type-label term, hero term. `topic` supports
 * multiple selections per article (standard, per Farhad 2026-09-02); this
 * resolves that down to one for display. Delegates to
 * SholaCore\Taxonomies::get_primary_topic() (editor-chosen primary, with
 * a same-as-before array_shift() fallback) when the plugin is active, per
 * CLAUDE.md §2 — the theme must not fatal-error if shola-core is inactive,
 * so it carries its own inline copy of that same fallback logic instead of
 * depending on the plugin class existing (same pattern as
 * shola_get_label()/shola_get_social_links() above).
 *
 * @param int|WP_Post $post Post ID or object.
 * @return WP_Term|false
 */
function shola_get_primary_topic( $post ) {
	if ( class_exists( '\SholaCore\Taxonomies' ) ) {
		return \SholaCore\Taxonomies::get_primary_topic( $post );
	}

	$terms = get_the_terms( $post, 'topic' );
	return ( $terms && ! is_wp_error( $terms ) ) ? array_shift( $terms ) : false;
}

/**
 * The small "مقاله" / "گزارش" / "یادداشت" / "ترجمه" kicker text every
 * card-style template (card.php, the homepage hero) shows above a post's
 * title.
 *
 * Added 2026-09-25 after Farhad relayed a client report of "confusion
 * between the three homepage sections" (تازه‌ترین مقاله‌ها, گزارش,
 * گزیده‌ها): both card.php and front-page.php's hero body previously
 * hardcoded this text to "مقاله" (or "یادداشت" for the aside post
 * format) unconditionally — a گزارش post landing in the گزارش section,
 * or as the homepage's featured/hero post, still displayed the word
 * "مقاله" on itself, which is a real, visible cause of exactly the kind
 * of "these look like the same thing" confusion the client described,
 * independent of any of the three sections' own query logic (each of
 * which was already independent and already sorted latest-first —
 * verified separately, not touched here).
 *
 * `report` taxonomy checked first, since a post can carry both a `topic`
 * and the `report` term — reports are their own content bucket
 * (front-page.php's گزارش section, taxonomy-report.php) and must read as
 * such everywhere, not just inside that one section.
 *
 * `shcore_is_selected` (ترجمه) checked third, added 2026-09-27: Farhad
 * flagged a ترجمه-flagged post showing as "مقاله" when it led the
 * homepage hero — same hardcoded-label class of bug this function was
 * built to fix, just for the newer ترجمه flag. Checked after report/aside
 * rather than first, so a post that's also a گزارش or a یادداشت still
 * reads as that (its more specific content type) even if also flagged
 * ترجمه.
 *
 * `editors_pick` checked first of all, added 2026-10-01 alongside that
 * new CPT reusing card.php (its own archive, archive-editors_pick.php) —
 * without this, the function's final fallback would mislabel every
 * گزیده‌ها card as "مقاله", the exact class of bug this function exists
 * to prevent, just for a content type that didn't exist yet when it was
 * written.
 *
 * @param int|WP_Post $post Post ID or object.
 * @return string
 */
function shola_get_content_type_label( $post ) {
	if ( 'editors_pick' === get_post_type( $post ) ) {
		return __( 'گزیده', 'shola-jawid' );
	}

	if ( has_term( 'reports', 'report', $post ) ) {
		return __( 'گزارش', 'shola-jawid' );
	}

	if ( has_post_format( 'aside', $post ) ) {
		return __( 'یادداشت', 'shola-jawid' );
	}

	if ( (bool) get_post_meta( $post instanceof WP_Post ? $post->ID : $post, 'shcore_is_selected', true ) ) {
		return __( 'ترجمه', 'shola-jawid' );
	}

	return __( 'مقاله', 'shola-jawid' );
}

/**
 * Shared query for ترجمه (Translation, renamed from گزیده‌ها/Selected
 * 2026-09-27 — same meta key, mechanism, and function name, label only)
 * — added 2026-09-16, used by both front-page.php's homepage tile and
 * page-selected.php's full archive, so the two can't drift apart on what
 * counts as "selected."
 *
 * Originally built on WordPress's native Sticky Post flag (no new admin UI
 * at all), but Farhad found live that the "Stick to the front page"
 * checkbox never rendered for his test account — in either the block
 * editor or Quick Edit. Traced to a genuine WordPress core restriction:
 * that checkbox only ever appears for a user who can edit *other* users'
 * posts (`edit_others_posts`), not to نویسنده/Author or below. Confirmed
 * nothing in this codebase touches that capability (grepped both the theme
 * and plugin) — this is stock WordPress behavior, not a bug introduced
 * here. Farhad then explicitly asked for the feature to not be
 * role-restricted, so this switched same-session to the dedicated
 * `shcore_is_selected` postmeta checkbox (class-meta-fields.php,
 * "اطلاعات مقاله" box) — gated only by `edit_post`, same as every other
 * field on that post type, so any role that can edit a given article can
 * mark it.
 *
 * @param array $extra_args Additional/overriding WP_Query args (e.g. `posts_per_page`, `paged`).
 * @return WP_Query
 */
function shola_get_selected_query( $extra_args = array() ) {
	$args = array(
		'post_type'           => 'post',
		'meta_key'            => 'shcore_is_selected', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- small, bounded flag, same pattern as the Most Viewed panel's own meta-based query.
		'meta_value'          => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		'orderby'             => 'date',
		'order'               => 'DESC',
		/*
		 * ignore_sticky_posts => true — added 2026-09-25, same investigation
		 * as front-page.php's own hero/تازه‌ترین مقاله‌ها/گزارش queries (see
		 * their matching comments): without this, WP_Query force-prepends
		 * any post marked with WordPress's native "Stick to the front page"
		 * flag ahead of this query's real date-sorted results, regardless of
		 * `meta_query`/`orderby` — capable of both breaking the "latest
		 * first" guarantee this section promises and of silently pushing a
		 * genuinely-selected post out of the capped result set. This site's
		 * own گزیده‌ها feature is a dedicated postmeta flag specifically
		 * because native Sticky was rejected already (see this function's
		 * own docblock above) — it must never be allowed back in through
		 * WP_Query's default sticky-post handling.
		 */
		'ignore_sticky_posts' => true,
	);

	$args = \SholaCore\Language::add_language_filter( $args );

	return new WP_Query( array_merge( $args, $extra_args ) );
}

/**
 * Shared query for تراکت (leaflet) — added 2026-09-17, used by both
 * front-page.php's single-latest homepage teaser and page-leaflets.php's
 * full "بارگذاری بیشتر" archive, so the two can't drift on what counts as
 * a real, displayable تراکت entry.
 *
 * Excludes any leaflet with no featured image via a `_thumbnail_id EXISTS`
 * meta_query — confirmed with Farhad (2026-09-17) rather than falling back
 * to shola_get_featured_image()'s generic placeholder: for this content
 * type the featured image *is* the content, so an entry with none isn't a
 * real leaflet yet (most likely mid-upload by a non-technical staff
 * member), not something to show with a placeholder image standing in.
 *
 * @param array $extra_args Additional/overriding WP_Query args (e.g. `posts_per_page`, `paged`).
 * @return WP_Query
 */
function shola_get_leaflets_query( $extra_args = array() ) {
	$args = array(
		'post_type'  => 'leaflet',
		'orderby'    => 'date',
		'order'      => 'DESC',
		'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- single EXISTS clause on a native, indexed postmeta key.
			array(
				'key'     => '_thumbnail_id',
				'compare' => 'EXISTS',
			),
		),
	);

	$args = \SholaCore\Language::add_language_filter( $args );

	return new WP_Query( array_merge( $args, $extra_args ) );
}

/**
 * Renders the homepage hero's kicker/title/dek/date block — identical
 * markup between the `single` and `lead_rail` hero_section layouts
 * (front-page.php), only what wraps around it differs. Pulled into one
 * shared helper, 2026-09-10 (Phase 17 continued), so the two layout
 * branches in front-page.php can't silently drift apart from each other
 * over time.
 *
 * @param WP_Post $hero The headline article.
 * @return void
 */
function shola_render_hero_body( $hero ) {
	$hero_term = shola_get_primary_topic( $hero );
	?>
	<p class="type-label">
		<svg class="glyph" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M2 2h9a3 3 0 0 1 3 3v9H5a3 3 0 0 1-3-3V2Zm1 1v8a2 2 0 0 0 2 2h8V5a2 2 0 0 0-2-2H3Z"/></svg>
		<?php
		/*
		 * shola_get_content_type_label(), not a hardcoded "مقاله" — fixed
		 * 2026-09-25. The hero always shows whichever post is truly latest
		 * across articles/reports/گزیده‌ها combined (front-page.php's
		 * $hero_query has never filtered by type), but this label always
		 * printed "مقاله" regardless, so a گزارش post leading the homepage
		 * displayed as if it were a plain article — part of the same
		 * mislabeling Farhad relayed from the client. See that function's
		 * docblock (this file) for the full reasoning.
		 */
		?>
		<span><?php echo esc_html( shola_get_content_type_label( $hero ) ); ?></span>
		<?php if ( $hero_term ) : ?>
			<?php
			$hero_term_lang = \SholaCore\Language::current();
			$hero_term_link = shola_build_term_link_for_lang( $hero_term, $hero_term_lang );
			$hero_term_link = $hero_term_link ? $hero_term_link : get_term_link( $hero_term );
			?>
			<span class="divider">/</span>
			<a href="<?php echo esc_url( $hero_term_link ); ?>"><?php echo esc_html( shola_get_term_label( $hero_term, $hero_term_lang ) ); ?></a>
		<?php endif; ?>
	</p>
	<h1 class="h-display">
		<a href="<?php echo esc_url( get_permalink( $hero ) ); ?>"><?php echo esc_html( get_the_title( $hero ) ); ?></a>
	</h1>
	<?php
	/*
	 * Excerpt (.dek) removed sitewide from the hero, 2026-09-27: client
	 * feedback (relayed by Farhad) that a long excerpt covered too much
	 * of the featured photo. Kept: type-label, title, date.
	 *
	 * Byline (author/username) removed site-wide, 2026-09-02, per the
	 * client's explicit instruction (relayed by Farhad) — the date
	 * stays.
	 */
	?>
	<p class="card-byline">
		<?php echo shola_date_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static, trusted inline SVG, not user input. ?>
		<time datetime="<?php echo esc_attr( shola_get_iso_datetime( $hero ) ); ?>"><?php echo esc_html( get_the_date( '', $hero ) ); ?></time>
	</p>
	<?php
}

/**
 * The headline article's photo for the homepage header, keeping the part
 * the editor chose (top/center/bottom) in view. The shola_hero_wide file is
 * already cut around its center, so top/bottom use the uncut photo.
 *
 * @param WP_Post $hero The headline article.
 * @return string HTML img element.
 */
function shola_get_hero_image( $hero ) {
	$position = get_post_meta( $hero->ID, 'shcore_hero_image_position', true );
	$attr     = array( 'loading' => 'eager' );
	if ( ! in_array( $position, array( 'top', 'bottom' ), true ) ) {
		return shola_get_featured_image( $hero, 'shola_hero_wide', $attr );
	}

	$attr['class'] = 'hero-img--' . $position;
	return shola_get_featured_image( $hero, '2048x2048', $attr );
}

/**
 * Renders the "latest issue of a publication" card content shown by three
 * hero_section layouts (front-page.php): `lead_rail`'s side column,
 * `overlay`'s floating card, and `feature_card`'s rail column. Identical
 * content either way — cover, publication name + issue number, dek,
 * "دریافت شماره" button — only the layouts' own CSS differs in how the
 * surrounding card is positioned/colored. Pulled into one shared helper,
 * 2026-09-10, so a future content change to this card can't be made in
 * one layout and forgotten in the others.
 *
 * @param WP_Post $issue The issue post to feature.
 * @param WP_Term $pub_term The issue's publication term.
 * @param array   $args {
 *     @type bool $show_title  Whether to render the publication name/issue
 *                             number heading. Default true. `feature_card`
 *                             (2026-09-24) passes false — Farhad's explicit
 *                             ask, relayed after the client reviewed a live
 *                             screenshot, to drop the title text there.
 *     @type bool $show_button Whether to render the "دریافت شماره" button.
 *                             Default true. `feature_card` (2026-09-24)
 *                             also passes false for this — Farhad's
 *                             explicit ask to drop the download button
 *                             from that layout's rail entirely.
 * }
 * @return void
 */
function shola_render_hero_publication_card( $issue, $pub_term, $args = array() ) {
	$issue_number = get_post_meta( $issue->ID, 'shcore_issue_number', true );
	$show_title   = isset( $args['show_title'] ) ? (bool) $args['show_title'] : true;
	$show_button  = isset( $args['show_button'] ) ? (bool) $args['show_button'] : true;
	// href fixed 2026-10-02 (spec-audit gap #33) — see front-page.php's
	// matching "دریافت شماره" button comment for the full reasoning.
	$pdf_id  = (int) get_post_meta( $issue->ID, 'shcore_pdf_id', true );
	$pdf_url = $pdf_id ? wp_get_attachment_url( $pdf_id ) : '';
	/*
	 * .hero-pub-card-kicker ("شمارهٔ جاری") removed site-wide, 2026-09-15,
	 * per the client's explicit ask (relayed by Farhad) — this was the
	 * one visible instance shared by both hero layouts that use this
	 * function (`lead_rail`'s rail, `overlay`'s floating card). The
	 * class's CSS rule is left in place (main.css) rather than deleted,
	 * in case a future layout wants the same kicker treatment — it
	 * simply has no markup to apply to here anymore.
	 */
	?>
	<a href="<?php echo esc_url( get_permalink( $issue ) ); ?>" class="hero-pub-card-cover reveal">
		<?php echo shola_get_featured_image( $issue, 'shola_issue_cover', array( 'loading' => 'eager' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- shola_get_featured_image() escapes internally. ?>
	</a>
	<?php if ( $show_title ) : ?>
		<h2 class="h-page"><a href="<?php echo esc_url( get_permalink( $issue ) ); ?>" class="link-quiet"><?php echo esc_html( shola_get_term_label( $pub_term, \SholaCore\Language::current() ) ); ?><?php echo $issue_number ? ' — ' . esc_html( $issue_number ) : ''; ?></a></h2>
	<?php endif; ?>
	<?php
	/*
	 * 18 -> 12 words, 2026-09-10: Farhad flagged this specifically on
	 * the widest rail context (rail_full's ~34%-viewport-wide panel) —
	 * at that width, 18 words wrapped into a noticeably wide block that
	 * read as sprawling rather than a tight caption. 12 sits inside his
	 * own suggested 10-12 range and below every other compact-card dek
	 * on the site (.card-spotlight uses 16) — this card is consistently
	 * the narrowest/most compact context a dek appears in, across all
	 * four hero layouts, not just rail_full.
	 */
	?>
	<p class="dek mt-sm"><?php echo esc_html( shola_trim_excerpt( $issue, 12 ) ); ?></p>
	<?php if ( $show_button ) : ?>
		<a class="btn btn-sm btn-primary mt-sm" <?php echo $pdf_url ? 'href="' . esc_url( $pdf_url ) . '" download' : 'href="' . esc_url( get_permalink( $issue ) ) . '"'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- esc_url() already applied in both branches; the rest is a static string, not user input. ?>><?php esc_html_e( 'دریافت شماره', 'shola-jawid' ); ?></a>
	<?php endif; ?>
	<?php
}

/**
 * Renders the "minimal cover" hero_section layout's floating publication
 * card (front-page.php, `minimal_cover`) — added 2026-09-16, per the client
 * (relayed by Farhad) finding the `overlay` layout's full card (kicker,
 * cover, dek, "دریافت شماره" button — shola_render_hero_publication_card())
 * too busy. Deliberately a separate, much smaller function rather than an
 * options flag on shola_render_hero_publication_card(): the two versions
 * share no markup beyond the cover link/title heading, and forking here
 * keeps that older function's docblock/behavior untouched for the three
 * layouts that still use it.
 *
 * Revised same day after Farhad reviewed the first pass live and found it
 * "too minimal... no feeling, no professionalism" — reworked against two
 * reference cards he shared, per his own explicit picks: no "جدید" badge,
 * no description text (both from reference #1); the issue date (calendar
 * icon, reusing shola_date_icon() — same convention as postcards site-wide)
 * instead of reference #1's tag/category chip, since this card has no real
 * per-issue category field to show there without inventing one; and the
 * red "مشاهده و دانلود نشریه" button from reference #2 (sharp corners, not
 * that reference's pill shape — Farhad's explicit sharp-corners call),
 * reusing the site's existing .btn/.btn-primary exactly as the other three
 * publication-card layouts already do, in place of reference #1's small
 * circular arrow icon so the card has one clear call to action, not two.
 *
 * Simplified again 2026-09-18, per the client (relayed by Farhad, with an
 * annotated screenshot circling the date + button for removal): the date
 * row and download button are gone, and the title moves above the cover
 * (was below) with its solid `--paper` background flush against the
 * cover's top edge — no gap, per the client's explicit "attached to the
 * top of the cover" instruction. The cover and title link both still
 * point to the issue's permalink, so the card keeps exactly one real
 * click target, just without a dedicated button element for it.
 *
 * Optional description strip added 2026-09-21, per Farhad relaying a
 * client request (e.g. "نشریه شعله جاوید شماره ۳۰ منتشر شد") — a short
 * announcement-style line between the title and the cover. Sourced from
 * a dedicated `shcore_hero_pub_description` postmeta field (its own
 * metabox, class-meta-fields.php), NOT the native excerpt — an initial
 * version reused the excerpt, but Farhad relayed an explicit client
 * correction: the excerpt/چکیده field must stay untouched for whatever
 * it's already used for, and this needed a genuinely separate field.
 * Only renders when an editor actually filled it in, so issues without
 * one keep the original title-straight-to-cover layout unchanged.
 * `--cinder-red` (a darker, distinct red already in the locked brand
 * token set) rather than repeating `--winston-red` again — the title
 * strip directly above already uses that exact color, and stacking the
 * same solid red twice would read as one oversized block instead of two
 * distinct, readable strips.
 *
 * Reused by `feature_card`'s rail column, 2026-09-24, with `show_title
 * => false` — Farhad's explicit ask, after comparing a live screenshot
 * against the client's reference sample, for that rail to show the
 * description above the cover with no title at all (that layout's rail
 * previously reused shola_render_hero_publication_card() instead, but
 * that function's own cover-then-title-then-dek anatomy didn't match
 * the reference; this function's existing description-above-cover
 * shape already did, once the title itself could be turned off).
 *
 * @param WP_Post $issue The issue post to feature.
 * @param WP_Term $pub_term The issue's publication term.
 * @param array   $args {
 *     @type bool $show_title  Whether to render the publication name/issue
 *                             number heading. Default true.
 *     @type bool $filled_icon Whether the description strip's bell glyph
 *                             uses the filled variant instead of the
 *                             default outline. Default false.
 * }
 * @return void
 */
function shola_render_hero_publication_card_minimal( $issue, $pub_term, $args = array() ) {
	$issue_number = get_post_meta( $issue->ID, 'shcore_issue_number', true );
	$description  = get_post_meta( $issue->ID, 'shcore_hero_pub_description', true );
	$permalink    = get_permalink( $issue );
	$show_title   = isset( $args['show_title'] ) ? (bool) $args['show_title'] : true;
	$filled_icon  = isset( $args['filled_icon'] ) ? (bool) $args['filled_icon'] : false;
	?>
	<?php if ( $show_title ) : ?>
		<h2 class="h-page hero-pub-card-minimal-title"><a href="<?php echo esc_url( $permalink ); ?>" class="link-quiet"><?php echo esc_html( shola_get_term_label( $pub_term, \SholaCore\Language::current() ) ); ?><?php echo $issue_number ? ' — ' . esc_html( $issue_number ) : ''; ?></a></h2>
	<?php endif; ?>
	<?php if ( $description ) : ?>
		<p class="hero-pub-card-minimal-desc">
			<?php echo shola_bell_icon( $filled_icon ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static, trusted inline SVG, not user input. ?>
			<span><?php echo esc_html( $description ); ?></span>
		</p>
	<?php endif; ?>
	<a href="<?php echo esc_url( $permalink ); ?>" class="hero-pub-card-minimal-cover reveal" aria-label="<?php echo esc_attr( get_the_title( $issue ) ); ?>">
		<?php echo shola_get_featured_image( $issue, 'shola_hero_minimal_cover', array( 'loading' => 'eager' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- shola_get_featured_image() escapes internally. ?>
	</a>
	<?php
}

/**
 * Renders the "filmstrip" hero layout's horizontal recent-articles strip
 * (front-page.php) — a scrollable row of template-parts/cards/hero-strip-
 * card.php thumbnails plus the two prev/next arrow buttons. The strip
 * scrolls natively (touch/trackpad/keyboard) with zero JS; assets/js/
 * main.js layers a slow auto-drift and wires the arrow buttons to
 * `scrollBy()` on top of that native behavior — see that file's own
 * "نوار افقی آخرین مقالات" section for why a native-scroll base was
 * chosen over a JS-only transform carousel (site must stay usable with
 * JS disabled, per CLAUDE.md §5).
 *
 * Not wrapped in `.wrap` (2026-09-13, revised same day per Farhad's
 * direct comparison against his reference screenshot — the first pass
 * sat in its own centered, padded band below the photo, reading as a
 * separate section rather than part of the hero): full-bleed like
 * `.hero-media` itself, with a negative margin in main.css §10.5
 * pulling it up to overlap the photo's bottom edge, matching the
 * reference's layered look instead of a clean handoff to the next
 * section.
 *
 * Fourth pass, still 2026-09-13: track width capped to ~4 cards (main
 * .css §10.5) with the rest reachable by scrolling/the arrows, masked
 * to fade out at its far edge instead of a hard clip, and both arrow
 * buttons grouped together in their own cluster after the track
 * (rather than one flanking each end) — all per Farhad's direct
 * comparison against his reference screenshot again.
 *
 * @param WP_Post[] $posts Recent articles to show, latest first.
 * @return void
 */
function shola_render_hero_filmstrip( $posts ) {
	if ( ! $posts ) {
		return;
	}
	?>
	<div class="hero-filmstrip" aria-label="<?php esc_attr_e( 'آخرین مقالات', 'shola-jawid' ); ?>">
		<div class="hero-filmstrip-track">
			<?php
			foreach ( $posts as $strip_post ) {
				get_template_part( 'template-parts/cards/hero-strip-card', null, array( 'post' => $strip_post ) );
			}
			?>
		</div>
		<?php
		/*
		 * Arrow direction, RTL: "prev" (an earlier/already-passed article
		 * in reading order) sits to the visual right and "next" to the
		 * visual left — same convention already used site-wide for
		 * pagination (paginate_links()'s 'prev_text' => '→' / 'next_text'
		 * => '←' in search.php and every taxonomy/archive template), not
		 * a literal copy of the reference screenshot's arrow shapes.
		 * Grouped together in one cluster (not one per end) per Farhad's
		 * explicit instruction, sitting at the track's faded (far) edge.
		 *
		 * Under LTR (main.css, English-version rollout), both icons are
		 * mirrored with a CSS transform rather than swapping which SVG
		 * goes in which button — the --prev/--next classes (and their
		 * data-filmstrip-dir/click behavior in main.js) stay tied to their
		 * real meaning; only which way the arrow glyph *points* flips.
		 */
		?>
		<div class="hero-filmstrip-controls">
			<button type="button" class="hero-filmstrip-arrow hero-filmstrip-arrow--prev" data-filmstrip-dir="-1" aria-label="<?php esc_attr_e( 'مقالهٔ قبلی', 'shola-jawid' ); ?>">
				<svg viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M6 3l5 5-5 5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
			</button>
			<button type="button" class="hero-filmstrip-arrow hero-filmstrip-arrow--next" data-filmstrip-dir="1" aria-label="<?php esc_attr_e( 'مقالهٔ بعدی', 'shola-jawid' ); ?>">
				<svg viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M10 3 5 8l5 5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
			</button>
		</div>
	</div>
	<?php
}

/**
 * Gets a term's name in a given language, from term-meta (one term,
 * two labels, not a second taxonomy). Falls back to the Persian name.
 *
 * @param \WP_Term $term Term object.
 * @param string   $lang 'fa' or 'en'.
 * @return string
 */
function shola_get_term_label( $term, $lang ) {
	if ( 'en' !== $lang ) {
		return $term->name;
	}

	$name_en = get_term_meta( $term->term_id, 'shcore_term_name_en', true );
	return $name_en ? $name_en : $term->name;
}

/**
 * A term's description for the current page. The field has no English
 * version, so Persian text is left out of English pages.
 *
 * @param \WP_Term $term Term object.
 * @return string
 */
function shola_get_term_description( $term ) {
	if ( 'en' === \SholaCore\Language::current() && preg_match( '/\p{Arabic}/u', $term->description ) ) {
		return '';
	}
	return $term->description;
}

/**
 * Gets a term's web-address slug in a given language. Same fallback idea
 * as shola_get_term_label() above: no English slug set yet means the
 * Persian slug is used until someone fills it in, never a broken link.
 *
 * @param \WP_Term $term Term object.
 * @param string   $lang 'fa' or 'en'.
 * @return string
 */
function shola_get_term_slug( $term, $lang ) {
	if ( 'en' !== $lang ) {
		return $term->slug;
	}

	$slug_en = get_term_meta( $term->term_id, 'shcore_term_slug_en', true );
	return $slug_en ? $slug_en : $term->slug;
}

/**
 * Builds a term's archive link in a given language — swaps the term's
 * slug segment for its English one and adds the `/en/` prefix.
 *
 * @param \WP_Term $term Term object.
 * @param string   $lang 'fa' or 'en'.
 * @return string|false False if the term has no real link at all.
 */
function shola_build_term_link_for_lang( $term, $lang ) {
	$fa_link = get_term_link( $term );
	if ( is_wp_error( $fa_link ) ) {
		return false;
	}
	if ( 'en' !== $lang ) {
		return $fa_link;
	}

	$slug_en  = shola_get_term_slug( $term, 'en' );
	$path     = (string) wp_parse_url( $fa_link, PHP_URL_PATH );
	$segments = array_values( array_filter( explode( '/', $path ) ) );
	foreach ( $segments as $i => $segment ) {
		if ( $segment === $term->slug ) {
			$segments[ $i ] = $slug_en;
		}
	}

	return home_url( '/en/' . implode( '/', $segments ) . '/' );
}

/**
 * Resolves a single post's language-switch destination: its paired
 * post's URL if a real, published pairing exists in the target
 * language; the given fallback otherwise. Shared by every single-post/
 * page branch of shola_get_language_switch_url() below.
 *
 * @param \WP_Post $post         Current post.
 * @param string   $target_lang  'fa' or 'en'.
 * @param string   $fallback_url Used when there's no usable pairing.
 * @return string
 */
function shola_get_paired_url_or_fallback( $post, $target_lang, $fallback_url ) {
	if ( ! ( $post instanceof WP_Post ) ) {
		return $fallback_url;
	}

	$paired_id = (int) get_post_meta( $post->ID, 'shcore_translation_id', true );
	if ( ! $paired_id || 'publish' !== get_post_status( $paired_id ) ) {
		return $fallback_url;
	}

	$paired_lang = get_post_meta( $paired_id, 'shcore_language', true );
	$paired_lang = $paired_lang ? $paired_lang : 'fa';
	if ( $paired_lang !== $target_lang ) {
		return $fallback_url;
	}

	// get_permalink() alone has no /en/ prefix — add it explicitly.
	$path = (string) wp_parse_url( get_permalink( $paired_id ), PHP_URL_PATH );
	return ( 'en' === $target_lang ) ? home_url( '/en' . $path ) : home_url( $path );
}

/**
 * The language switcher's actual destination for the current page.
 * Never a dead link — falls back to the target language's homepage.
 *
 * @param string $target_lang 'fa' or 'en' — the language to switch TO.
 * @return string
 */
function shola_get_language_switch_url( $target_lang ) {
	$target_lang = ( 'en' === $target_lang ) ? 'en' : 'fa';
	$homepage    = ( 'en' === $target_lang ) ? home_url( '/en/' ) : home_url( '/' );

	if ( is_front_page() ) {
		return $homepage;
	}

	// Landing pages for a content type exist at the same path in both languages — just add/remove /en/.
	$structural_templates = array(
		'page-publications.php',
		'page-library.php',
		'page-reports.php',
		'page-party-documents.php',
		'page-party-publications.php',
		'page-topics.php',
		'page-selected.php',
		'page-leaflets.php',
	);

	if ( is_page() ) {
		$post = get_queried_object();
		// get_page_template(), not get_page_template_slug() — the latter is empty for the naming-convention match every page-*.php here uses.
		$template = basename( (string) get_page_template() );

		if ( in_array( $template, $structural_templates, true ) ) {
			$path = (string) wp_parse_url( get_permalink( $post ), PHP_URL_PATH );
			return ( 'en' === $target_lang ) ? home_url( '/en' . $path ) : home_url( $path );
		}

		// A genuine editorial Page (دربارهٔ ما, ارتباط با حزب, ...).
		return shola_get_paired_url_or_fallback( $post, $target_lang, $homepage );
	}

	if ( is_singular() ) {
		return shola_get_paired_url_or_fallback( get_queried_object(), $target_lang, $homepage );
	}

	if ( is_tax() || is_category() || is_tag() ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term && class_exists( '\SholaCore\Category_Manager' ) && ! \SholaCore\Category_Manager::term_matches_language( $term, $target_lang ) ) {
			return $homepage;
		}
		$link = ( $term instanceof WP_Term ) ? shola_build_term_link_for_lang( $term, $target_lang ) : false;
		return $link ? $link : $homepage;
	}

	if ( is_post_type_archive() ) {
		// اطلاعیه‌ها/گزیده‌ها archives — fixed path, same reasoning as the
		// structural Pages above, just a real CPT archive instead of a Page.
		$archive_link = get_post_type_archive_link( get_query_var( 'post_type' ) );
		if ( $archive_link ) {
			$path = (string) wp_parse_url( $archive_link, PHP_URL_PATH );
			return ( 'en' === $target_lang ) ? home_url( '/en' . $path ) : home_url( $path );
		}
	}

	if ( is_search() ) {
		return ( 'en' === $target_lang ) ? home_url( '/en/search/' ) : home_url( '/search/' );
	}

	// 404, or anything not explicitly handled above — never a dead link.
	return $homepage;
}

/**
 * Prints the EN/فارسی switcher link — one shared render used from every
 * masthead layout (header.php's shared row, template-parts/masthead/
 * two-tier.php), so the URL-resolution logic above is never duplicated
 * per template, only this one small markup call is.
 *
 * @param string $extra_classes Additional CSS classes for this masthead layout's own spacing.
 * @return void
 */
function shola_render_language_switch_link( $extra_classes = '' ) {
	if ( class_exists( '\SholaCore\Language' ) && \SholaCore\Language::is_switcher_hidden() ) {
		return;
	}
	$target_lang = ( 'en' === \SholaCore\Language::current() ) ? 'fa' : 'en';
	$label       = ( 'en' === $target_lang ) ? 'EN' : __( 'فارسی', 'shola-jawid' );
	$url         = shola_get_language_switch_url( $target_lang );
	?>
	<a href="<?php echo esc_url( $url ); ?>" class="mast-btn mast-lang-switch <?php echo esc_attr( $extra_classes ); ?>" lang="<?php echo esc_attr( $target_lang ); ?>" hreflang="<?php echo esc_attr( $target_lang ); ?>"><?php echo esc_html( $label ); ?></a>
	<?php
}

/**
 * A small, icon-plus-input search form — added 2026-11-27 for the
 * footer (every breakpoint) and the mobile popup menu, neither of which
 * had any way to search before. Not a duplicate implementation of
 * search.php's own fuller form (term field + filter tabs): this is
 * deliberately minimal, matching the compact spaces it renders in.
 * Same language-aware base URL fix as search.php's own form — submits
 * to `/en/` on an English page, `/` on a Persian one, so the result
 * page's language always matches the page the visitor searched from.
 *
 * @param string $extra_classes Additional CSS classes for the <form>.
 * @param string $id_suffix     Appended to the input's id, so this can
 *                               render more than once on one page (the
 *                               footer and the menu panel both do)
 *                               without two elements sharing one id.
 * @return void
 */
function shola_render_compact_search_form( $extra_classes = '', $id_suffix = '' ) {
	$is_en       = ( class_exists( '\SholaCore\Language' ) && 'en' === \SholaCore\Language::current() );
	$action      = $is_en ? home_url( '/en/' ) : home_url( '/' );
	$input_id    = 'q-compact' . ( $id_suffix ? '-' . $id_suffix : '' );
	$placeholder = __( 'مثلاً: تورم، دهقان، آب', 'shola-jawid' );
	$label       = __( 'جست‌وجو', 'shola-jawid' );
	?>
	<form class="search-form-compact <?php echo esc_attr( $extra_classes ); ?>" action="<?php echo esc_url( $action ); ?>" method="get" role="search">
		<label class="screen-reader-text" for="<?php echo esc_attr( $input_id ); ?>"><?php echo esc_html( $label ); ?></label>
		<input class="field" type="search" id="<?php echo esc_attr( $input_id ); ?>" name="s" placeholder="<?php echo esc_attr( $placeholder ); ?>">
		<button type="submit" class="search-form-compact-btn" aria-label="<?php echo esc_attr( $label ); ?>">
			<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" aria-hidden="true"><circle cx="9.5" cy="9.5" r="8" pathLength="1"></circle><path d="m16 16 3 3" pathLength="1"></path></svg>
		</button>
	</form>
	<?php
}

/**
 * Does at least one real, published item matching these args exist in
 * the current page's language? The one shared check every hide-if-empty
 * decision uses — nav items, homepage panels, term links — per
 * english-version/03-content-architecture/complete-mirror-and-empty-
 * state-rule.md, so that logic lives in one place, not six.
 *
 * @param array $args A `get_posts()`-style args array (post_type, optional tax_query/meta_query).
 * @return bool
 */
function shola_lang_has_content( $args ) {
	$args = wp_parse_args(
		$args,
		array(
			'posts_per_page' => 1,
			'post_status'    => 'publish',
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);
	$args = \SholaCore\Language::add_language_filter( $args );

	return (bool) get_posts( $args );
}

/**
 * The masthead's hardcoded "quick nav" links (نشریات/موضوعات/کتابخانه/
 * دربارهٔ ما/اطلاعیه‌ها/تماس) — both header.php's default layout and
 * two-tier.php hardcode these same six targets as plain HTML, not a
 * wp_nav_menu(), so they need their own language-aware source instead
 * of just falling back to the stored Persian href/label on English pages.
 *
 * @return array<string,array{url:string,label:string}>
 */
function shola_get_masthead_quick_nav_items() {
	$is_en        = ( 'en' === \SholaCore\Language::current() );
	$about_page   = get_page_by_path( 'about' );
	$contact_page = get_page_by_path( 'contact' );

	return array(
		'home'          => array(
			'url'   => $is_en ? home_url( '/en/' ) : home_url( '/' ),
			'label' => $is_en ? 'Home' : __( 'صفحهٔ نخست', 'shola-jawid' ),
		),
		'search'        => array(
			/*
			 * `/en/search/` (no such rewrite rule exists) 404'd — found
			 * live, 2026-11-27. `/en/?s=` matches the Persian `/?s=`
			 * pattern exactly (an empty-but-present query string, which
			 * search.php already treats as "ask for a term", not "show
			 * everything" — see its own empty-query guard).
			 */
			'url' => $is_en ? home_url( '/en/?s=' ) : home_url( '/?s=' ),
		),
		'publications'  => array(
			'url'   => $is_en ? home_url( '/en/publications/' ) : home_url( '/publications/' ),
			'label' => $is_en ? 'Publications' : __( 'نشریات', 'shola-jawid' ),
		),
		'topics'        => array(
			'url'   => $is_en ? home_url( '/en/topics/' ) : home_url( '/topics/' ),
			'label' => $is_en ? 'All Topics' : __( 'موضوعات', 'shola-jawid' ),
		),
		'library'       => array(
			'url'   => $is_en ? home_url( '/en/library/' ) : home_url( '/library/' ),
			'label' => $is_en ? 'Library' : __( 'کتابخانه', 'shola-jawid' ),
		),
		'about'         => array(
			'url'   => $is_en ? shola_get_paired_url_or_fallback( $about_page, 'en', home_url( '/en/' ) ) : home_url( '/about/' ),
			'label' => $is_en ? 'About Us' : __( 'دربارهٔ ما', 'shola-jawid' ),
		),
		'announcements' => array(
			'url'   => $is_en ? home_url( '/en/announcements/' ) : home_url( '/announcements/' ),
			'label' => $is_en ? 'Announcements' : __( 'اطلاعیه‌ها', 'shola-jawid' ),
		),
		'contact'       => array(
			'url'   => $is_en ? shola_get_paired_url_or_fallback( $contact_page, 'en', home_url( '/en/' ) ) : home_url( '/contact/' ),
			'label' => $is_en ? 'Contact Us' : __( 'تماس', 'shola-jawid' ),
		),
	);
}

/**
 * URL of a section that lives at the same path in both languages
 * (/announcements/, /leaflets/, ...), in the current page's language.
 *
 * @param string $path Root-relative path with both slashes, e.g. '/leaflets/'.
 * @return string
 */
function shola_get_section_url( $path ) {
	return home_url( ( 'en' === \SholaCore\Language::current() ? '/en' : '' ) . $path );
}

/**
 * Does this specific Page (دربارهٔ ما, ارتباط با حزب, or any other plain
 * informational Page) have a real, published English version? A
 * pairing check, not a content-type count — see the complete-mirror
 * rule's own distinction between "does this content type have any
 * English items" (shola_lang_has_content() above) and "has THIS
 * specific page been translated."
 *
 * @param int $page_id Page ID.
 * @return bool
 */
function shola_page_has_english_version( $page_id ) {
	if ( 'en' === get_post_meta( $page_id, 'shcore_language', true ) ) {
		return true; // The page itself already is the English version.
	}

	$paired_id = (int) get_post_meta( $page_id, 'shcore_translation_id', true );
	return $paired_id && 'publish' === get_post_status( $paired_id );
}

/**
 * Gives an English page the same design as its Persian version: a page
 * linked to «ارتباط با حزب» (or named contact-en) uses page-contact.php.
 *
 * @param string $template Template file WordPress chose.
 * @return string
 */
function shola_use_persian_page_template( $template ) {
	$page = get_queried_object();
	if ( ! $page instanceof WP_Post || get_page_template_slug( $page ) || 'en' !== get_post_meta( $page->ID, 'shcore_language', true ) ) {
		return $template;
	}

	$paired = get_post( (int) get_post_meta( $page->ID, 'shcore_translation_id', true ) );
	$slug   = $paired instanceof WP_Post && 'page' === $paired->post_type && $paired->ID !== $page->ID ? $paired->post_name : preg_replace( '/-en$/', '', $page->post_name );
	$design = in_array( $slug, array( 'contact', 'about' ), true ) ? locate_template( 'page-' . $slug . '.php' ) : '';

	return $design ? $design : $template;
}
add_filter( 'page_template', 'shola_use_persian_page_template' );

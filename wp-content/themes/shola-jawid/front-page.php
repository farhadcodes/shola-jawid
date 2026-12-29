<?php
/**
 * Template: front-page.php — homepage.
 *
 * Converted from 03_UI_Design/shola-jawid-ui/pages/body-index.html
 * (Phase 4.2). Zero inline style="" attributes — all replaced with
 * classes already in assets/css/main.css or added during this
 * conversion (see the "WP conversion (Phase 4.2)" comments in that
 * file).
 *
 * Section order, last changed 2026-09-08 (Phase 16, client decision
 * relayed by Farhad): headline article, تازه‌ترین مقالات, گزارش, نشریات
 * (شمارهٔ جاری), انتشارات حزب, کتابخانه, اسناد حزب, موضوعات. اسناد حزب
 * moved down from right after گزارش (its position since 2026-09-07) to
 * directly above موضوعات at the very bottom — the client wanted it
 * lower in the page's hierarchy, below the other homepage shelves
 * (نشریات/انتشارات حزب/کتابخانه) rather than above them, while staying
 * above the topics list. See docs/CHANGELOG.md for the full record,
 * including the background-band fix this move required (نشریات's
 * background changed plain → cream, since گزارش — also plain — landed
 * directly above it once اسناد حزب moved out from between them).
 *
 * Before that, order changed 2026-09-07 (client decision, relayed by
 * Farhad): تازه‌ها (the standalone "recent" grid) was removed entirely,
 * not just relabeled — the client concluded it and مقالات were
 * duplicating the same content, so the homepage now shows one merged
 * "latest articles" section directly under the hero instead of two (see
 * docs/CHANGELOG.md). A newsletter signup band was in an earlier
 * version of this page and is deliberately not present — removed
 * 2026-08-08, per Farhad (see docs/CHANGELOG.md).
 *
 * اطلاعیه‌ها is back on the homepage as of 2026-09-07 (Phase 11) — not as
 * its own full section like the one removed 2026-08-24, but as a
 * spotlight tile embedded inside تازه‌ترین مقالات's own grid (see that
 * section's query comment below and template-parts/cards/announcement-
 * spotlight.php). The 2026-08-24 removal note above is history, not a
 * standing rule against اطلاعیه‌ها appearing on the homepage at all.
 *
 * @package shola-jawid
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

/*
 * Hero — single latest مقاله. Unchanged behavior/markup from the
 * previous تازه‌ها query's hero (same shola_get_featured_image() call,
 * same fields) — only the standalone "recent grid" this hero used to
 * sit above is gone, merged into تازه‌ترین مقالات below (2026-09-07;
 * see this file's own top docblock and docs/CHANGELOG.md).
 *
 * The headline article itself is never affected by which hero_section
 * variant is active (added 2026-09-10, Phase 17 continued — see
 * shola-core's hero_section CPT docblock): it always stays "latest
 * published post," computed live here exactly as before. Only the
 * *layout wrapped around it* (single vs. lead_rail) and an optional
 * rail alongside it depend on the active hero_section entry.
 */
$hero_query = new WP_Query(
	\SholaCore\Language::add_language_filter(
		array(
			'post_type'           => 'post',
			'posts_per_page'      => 1,
			'orderby'             => 'date',
			'order'               => 'DESC',
			/*
			 * ignore_sticky_posts => true — added 2026-09-25, per Farhad
			 * relaying a client report of "confusion between the three
			 * homepage sections" and articles disappearing after marking one
			 * گزیده‌ها. Without this, WP_Query force-prepends whatever post
			 * carries WordPress's own native "Stick to the front page" flag
			 * ahead of true date order — silently overriding "the hero is
			 * always whichever of the three is genuinely latest" with a stale
			 * sticky post instead. That native checkbox is a completely
			 * separate WordPress feature from this site's own hero_section CPT
			 * and گزیده‌ها flag, and (per shola_get_selected_query()'s own
			 * docblock) is only visible to مدیر/سردبیر-level accounts able to
			 * edit other users' posts — exactly the accounts most likely to be
			 * the client's own login, and exactly the reported symptom shape:
			 * one post checked, others pushed out of a capped result set.
			 */
			'ignore_sticky_posts' => true,
		)
	)
);
$hero       = $hero_query->have_posts() ? $hero_query->posts[0] : null;

/*
 * Active hero_section lookup (2026-09-10). No active entry (e.g. the
 * CPT exists but every entry was somehow left inactive) degrades to
 * 'single' — today's only layout — rather than breaking the homepage;
 * see class-post-types.php's hero_section docblock for why this CPT
 * never controls *which* article leads, only the layout around it.
 */
$active_hero        = \SholaCore\Meta_Fields::get_active_hero_section( \SholaCore\Language::current() );
$hero_layout        = $active_hero ? get_post_meta( $active_hero->ID, 'shcore_hero_layout', true ) : 'single';
$hero_layout        = $hero_layout ? $hero_layout : 'single';
$hero_rail_issue    = null;
$hero_rail_pub_term = null;

if ( $hero && in_array( $hero_layout, array( 'lead_rail', 'overlay', 'rail_full', 'minimal_cover', 'feature_card' ), true ) ) {
	$rail_pub_slug      = get_post_meta( $active_hero->ID, 'shcore_hero_rail_publication', true );
	$rail_pub_slug      = $rail_pub_slug ? $rail_pub_slug : 'shola-jawid';
	$hero_rail_pub_term = get_term_by( 'slug', $rail_pub_slug, 'publication' );

	if ( $hero_rail_pub_term && ! is_wp_error( $hero_rail_pub_term ) ) {
		$hero_rail_args  = array(
			'post_type'      => 'issue',
			'posts_per_page' => 1,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- small, fixed-vocabulary taxonomy, one row.
				array(
					'taxonomy' => 'publication',
					'field'    => 'term_id',
					'terms'    => $hero_rail_pub_term->term_id,
				),
			),
		);
		$hero_rail_query = new WP_Query( \SholaCore\Language::add_language_filter( $hero_rail_args ) );
		$hero_rail_issue = $hero_rail_query->have_posts() ? $hero_rail_query->posts[0] : null;

		// English: with no issue of that publication yet, use the newest English issue of any publication.
		if ( ! $hero_rail_issue && 'en' === \SholaCore\Language::current() ) {
			unset( $hero_rail_args['tax_query'] );
			$hero_rail_query = new WP_Query( \SholaCore\Language::add_language_filter( $hero_rail_args ) );
			$hero_rail_issue = $hero_rail_query->have_posts() ? $hero_rail_query->posts[0] : null;
			$hero_rail_terms = $hero_rail_issue ? get_the_terms( $hero_rail_issue, 'publication' ) : array();
			if ( $hero_rail_terms && ! is_wp_error( $hero_rail_terms ) ) {
				$hero_rail_pub_term = $hero_rail_terms[0];
			}
		}
	}

	// No issue found for the configured publication (none published
	// yet) — fall back to the single layout rather than showing a
	// hero with a half-empty rail.
	if ( ! $hero_rail_issue ) {
		$hero_layout = 'single';
	}
}

/*
 * نوار افقی آخرین مقالات (2026-09-13, Phase 24 — fifth hero layout, per a
 * client reference screenshot relayed by Farhad): the site's other recent
 * articles, latest first, excluding the headline article itself so it
 * isn't shown twice in the same hero (Farhad's explicit instruction —
 * unlike تازه‌ترین مقالات further down the page, which deliberately does
 * NOT exclude the hero, per the older 2026-09-02 decision for that
 * unrelated section). Fixed count, not an editor-configurable field —
 * matches how every other homepage query on this page (تازه‌ترین مقالات,
 * etc.) already uses a fixed number rather than a setting.
 */
$hero_filmstrip_posts = array();
if ( $hero && 'filmstrip' === $hero_layout ) {
	$hero_filmstrip_args  = array(
		'post_type'           => 'post',
		'posts_per_page'      => 10,
		'orderby'             => 'date',
		'order'               => 'DESC',
		'post__not_in'        => array( $hero->ID ),
		'ignore_sticky_posts' => true, // See $hero_query's own comment above for why.
	);
	$hero_filmstrip_query = new WP_Query( \SholaCore\Language::add_language_filter( $hero_filmstrip_args ) );
	$hero_filmstrip_posts = $hero_filmstrip_query->posts;

	// No other articles to show yet — fall back to the plain single
	// layout rather than a hero with an empty strip below it.
	if ( ! $hero_filmstrip_posts ) {
		$hero_layout = 'single';
	}
}
?>

<?php if ( $hero && 'single' === $hero_layout ) : ?>
	<section class="hero-lead" aria-label="<?php esc_attr_e( 'مقالهٔ سرخط', 'shola-jawid' ); ?>">
		<a href="<?php echo esc_url( get_permalink( $hero ) ); ?>" class="hero-media" aria-hidden="true" tabindex="-1">
			<?php echo shola_get_hero_image( $hero ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside shola_get_featured_image(). ?>
		</a>
		<div class="wrap">
			<div class="hero-body">
				<?php shola_render_hero_body( $hero ); ?>
			</div>
		</div>
	</section>

	<hr class="rule wrap">
<?php elseif ( $hero && 'lead_rail' === $hero_layout ) : ?>
	<?php
	/*
	 * لید + ستون نشریه (2026-09-10, Phase 17 continued): the headline
	 * hero stays visually identical to the `single` layout above (same
	 * .hero-media/.wrap/.hero-body markup, just nested one level deeper
	 * inside .hero-main so the photo's dark scrim/gradient — moved onto
	 * .hero-main in CSS — doesn't stretch across the rail column too).
	 * The rail beside it always shows whichever publication the active
	 * hero_section entry names (شعله جاوید by default), never a
	 * manually-picked issue — see this file's hero_rail_* query above.
	 *
	 * Deliberately no rtl-specific left/right logic here: .hero-main
	 * simply comes first in the DOM and .hero-rail second, so CSS's
	 * normal (logical, not physical) flex ordering already puts the
	 * rail on the visual left in this RTL layout — matching the
	 * client's own description of the request — with no hardcoded side.
	 */
	?>
	<section class="hero-lead hero-lead--with-rail" aria-label="<?php esc_attr_e( 'مقالهٔ سرخط', 'shola-jawid' ); ?>">
		<div class="hero-main">
			<a href="<?php echo esc_url( get_permalink( $hero ) ); ?>" class="hero-media" aria-hidden="true" tabindex="-1">
				<?php echo shola_get_hero_image( $hero ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside shola_get_featured_image(). ?>
			</a>
			<div class="wrap">
				<div class="hero-body">
					<?php shola_render_hero_body( $hero ); ?>
				</div>
			</div>
		</div>
		<aside class="hero-rail" aria-label="<?php esc_attr_e( 'شمارهٔ جاری', 'shola-jawid' ); ?>">
			<?php shola_render_hero_publication_card( $hero_rail_issue, $hero_rail_pub_term ); ?>
		</aside>
	</section>

	<hr class="rule wrap">
<?php elseif ( $hero && 'overlay' === $hero_layout ) : ?>
	<?php
	/*
	 * کارت شناور روی تصویر (2026-09-10, Phase 17 continued): a third
	 * layout per a client idea (relayed by Farhad, with a sketch) — same
	 * full-bleed photo/headline as `single` (identical .hero-media/.wrap/
	 * .hero-body, so it shares that layout's CSS untouched), with
	 * .hero-pub-card added as a third child of .hero-lead showing the
	 * same publication-card content as lead_rail's rail.
	 *
	 * .hero-pub-card is deliberately NOT nested inside .wrap: .wrap is
	 * position:absolute, so a static sibling of it inside .hero-lead
	 * (position:relative) naturally renders directly below the photo in
	 * normal document flow at narrow widths (mobile) — no separate
	 * mobile-only markup branch needed. Above the mobile breakpoint,
	 * CSS switches it to position:absolute to float over the photo's
	 * lower corner instead. Same RTL approach as lead_rail: no hardcoded
	 * left/right, positioned via the logical inset-inline-end property.
	 */
	?>
	<section class="hero-lead hero-lead--overlay" aria-label="<?php esc_attr_e( 'مقالهٔ سرخط', 'shola-jawid' ); ?>">
		<a href="<?php echo esc_url( get_permalink( $hero ) ); ?>" class="hero-media" aria-hidden="true" tabindex="-1">
			<?php echo shola_get_hero_image( $hero ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside shola_get_featured_image(). ?>
		</a>
		<div class="wrap">
			<div class="hero-body">
				<?php shola_render_hero_body( $hero ); ?>
			</div>
		</div>
		<div class="hero-pub-card" aria-label="<?php esc_attr_e( 'شمارهٔ جاری', 'shola-jawid' ); ?>">
			<?php shola_render_hero_publication_card( $hero_rail_issue, $hero_rail_pub_term ); ?>
		</div>
	</section>

	<hr class="rule wrap">
<?php elseif ( $hero && 'minimal_cover' === $hero_layout ) : ?>
	<?php
	/*
	 * کاور مینیمال روی تصویر (Added 2026-09-16, sixth layout): the client
	 * found `overlay`'s floating card above too busy (relayed by Farhad,
	 * with an annotated screenshot marking the description and "دریافت
	 * شماره" button for removal) and asked for a minimal cover-only
	 * card, inspired by a plain image+title card reference. Structurally
	 * identical to `overlay` (same full-bleed .hero-media/.wrap/.hero-
	 * body, same floating-corner card position/breakpoint — see main.css
	 * §10.3b) — the only difference is which function fills the floating
	 * card: shola_render_hero_publication_card_minimal() (cover + title
	 * only) instead of shola_render_hero_publication_card() (kicker/
	 * cover/title/dek/button). `overlay` itself is untouched; this is an
	 * additional, separately selectable layout, not a replacement.
	 */
	?>
	<section class="hero-lead hero-lead--overlay" aria-label="<?php esc_attr_e( 'مقالهٔ سرخط', 'shola-jawid' ); ?>">
		<a href="<?php echo esc_url( get_permalink( $hero ) ); ?>" class="hero-media" aria-hidden="true" tabindex="-1">
			<?php echo shola_get_hero_image( $hero ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside shola_get_featured_image(). ?>
		</a>
		<div class="wrap">
			<div class="hero-body">
				<?php shola_render_hero_body( $hero ); ?>
			</div>
		</div>
		<div class="hero-pub-card-minimal" aria-label="<?php esc_attr_e( 'شمارهٔ جاری', 'shola-jawid' ); ?>">
			<?php shola_render_hero_publication_card_minimal( $hero_rail_issue, $hero_rail_pub_term ); ?>
		</div>
	</section>

	<hr class="rule wrap">
<?php elseif ( $hero && 'rail_full' === $hero_layout ) : ?>
	<?php
	/*
	 * مقالهٔ سرخط + ستون نشریهٔ تمام‌عرض (2026-09-10, Phase 17 continued):
	 * a fourth layout per a client sketch — visually the same idea as
	 * `lead_rail` (a solid-color rail with the publication card beside
	 * the full-size headline photo), but full-bleed edge-to-edge on the
	 * rail's outer side instead of staying inside the centered 1200px
	 * content column `lead_rail` deliberately uses. Reuses .hero-main
	 * (full generic scrim/text-overlay treatment, no modifier needed)
	 * and .hero-rail (crimson bg, white text, inverted button — all
	 * already scoped to the plain class name, not `.hero-lead--with-
	 * rail` specifically) for the shared inner styling, but a distinct
	 * `.hero-lead--rail-full` outer class so none of `lead_rail`'s own
	 * compact-height clamp or narrowed cover-size rules apply here —
	 * this layout keeps the full viewport-based height `single`/
	 * `overlay` already use, matching the client's sketch (a tall
	 * panel, not a short banner), with its own, separately-tuned rail
	 * width/cover sizing in main.css §10.4.
	 *
	 * DOM order unchanged from `lead_rail`: .hero-main first, .hero-rail
	 * second — RTL's normal reading-order flow puts the rail on the
	 * visual left with no hardcoded side, same as every other multi-
	 * column hero layout this project has built.
	 */
	?>
	<section class="hero-lead hero-lead--rail-full" aria-label="<?php esc_attr_e( 'مقالهٔ سرخط', 'shola-jawid' ); ?>">
		<div class="hero-main">
			<a href="<?php echo esc_url( get_permalink( $hero ) ); ?>" class="hero-media" aria-hidden="true" tabindex="-1">
				<?php echo shola_get_hero_image( $hero ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside shola_get_featured_image(). ?>
			</a>
			<div class="wrap">
				<div class="hero-body">
					<?php shola_render_hero_body( $hero ); ?>
				</div>
			</div>
		</div>
		<aside class="hero-rail" aria-label="<?php esc_attr_e( 'شمارهٔ جاری', 'shola-jawid' ); ?>">
			<?php shola_render_hero_publication_card( $hero_rail_issue, $hero_rail_pub_term ); ?>
		</aside>
	</section>

	<hr class="rule wrap">
<?php elseif ( $hero && 'filmstrip' === $hero_layout ) : ?>
	<?php
	/*
	 * مقالهٔ سرخط + نوار افقی آخرین مقالات (2026-09-13, Phase 24): a fifth
	 * layout per a client reference screenshot (a modern SaaS-style hero
	 * with a card filmstrip beneath it) — adapted for this site rather
	 * than copied literally, per Farhad's own instruction: no CTA button
	 * or star-rating (neither makes sense here), and mirrored for RTL
	 * reading order instead of the reference's LTR layout.
	 *
	 * `hero-lead--filmstrip` added (Phase 24, third pass, still
	 * 2026-09-13) after Farhad flagged the strip sitting low enough to
	 * clip below the first viewport, and the headline text crowding the
	 * overlapping strip below it: unlike every other layout, this one
	 * needs a shorter photo (freeing vertical room for the strip inside
	 * the same first screen) and more breathing room under the headline
	 * text before the overlap starts — both handled by this modifier in
	 * main.css §10.5, not by touching `single`'s own shared rules.
	 */
	?>
	<section class="hero-lead hero-lead--filmstrip" aria-label="<?php esc_attr_e( 'مقالهٔ سرخط', 'shola-jawid' ); ?>">
		<a href="<?php echo esc_url( get_permalink( $hero ) ); ?>" class="hero-media" aria-hidden="true" tabindex="-1">
			<?php echo shola_get_hero_image( $hero ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside shola_get_featured_image(). ?>
		</a>
		<div class="wrap">
			<div class="hero-body">
				<?php shola_render_hero_body( $hero ); ?>
			</div>
		</div>
	</section>

	<?php shola_render_hero_filmstrip( $hero_filmstrip_posts ); ?>

	<hr class="rule wrap">
<?php elseif ( $hero && 'feature_card' === $hero_layout ) : ?>
	<?php
	/*
	 * دوستونی: کارت مقالهٔ ویژه + ستون نشریه (added 2026-09-24, redesigned
	 * 2026-10-07 — see main.css §10.6 for the full redesign rationale).
	 * Markup unchanged by the redesign: `.hero-feature-main` holds the
	 * photo (`.hero-media`) and the text block (`.hero-feature-card-box`)
	 * as siblings — originally an absolutely-positioned overlay box, now
	 * a normal in-flow block below the photo, purely via CSS. Publication
	 * rail still on the visual left (reading-end) via DOM order alone,
	 * same no-hardcoded-side convention every multi-column hero layout
	 * here uses. shola_render_hero_body()/shola_render_hero_publication_
	 * card_minimal() both reused unchanged — only the surrounding CSS
	 * changed.
	 */
	?>
	<section class="hero-lead hero-lead--feature-card" aria-label="<?php esc_attr_e( 'مقالهٔ سرخط', 'shola-jawid' ); ?>">
		<?php
		/*
		 * .hero-feature-card-inner — added 2026-09-26, per Farhad's live
		 * test request for this layout's background to match تازه‌ترین
		 * مقاله‌ها's cream, edge to edge. `.hero-lead--feature-card` itself
		 * is now the plain, unconstrained full-width section (background
		 * lives there, main.css), and this inner wrapper carries the
		 * flex/max-width/gap/padding this layout's photo+rail row always
		 * had — the same "full-bleed section + centered inner column"
		 * split every other homepage section already uses (.sect-cream +
		 * .wrap), just under this layout's own class name since its
		 * gap/flex/padding values are specific to it, not the sitewide
		 * .wrap ones.
		 */
		?>
		<div class="hero-feature-card-inner">
			<div class="hero-feature-main">
				<a href="<?php echo esc_url( get_permalink( $hero ) ); ?>" class="hero-media" aria-hidden="true" tabindex="-1">
					<?php echo shola_get_hero_image( $hero ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside shola_get_featured_image(). ?>
				</a>
				<div class="hero-feature-card-box">
					<?php shola_render_hero_body( $hero ); ?>
				</div>
			</div>
			<aside class="hero-rail hero-feature-card-rail" aria-label="<?php esc_attr_e( 'شمارهٔ جاری', 'shola-jawid' ); ?>">
				<?php
				shola_render_hero_publication_card_minimal(
					$hero_rail_issue,
					$hero_rail_pub_term,
					array(
						'show_title'  => false,
						'filled_icon' => true,
					)
				);
				?>
			</aside>
		</div>
	</section>

	<hr class="rule wrap">
<?php endif; ?>

<?php
/*
 * تازه‌ترین مقالات (renamed from مقالات, 2026-09-07) — latest 6 posts of
 * type `post`, every topic combined. This used to be a separate section
 * sitting below a standalone تازه‌ها "recent" grid (hero + 6 more
 * articles), with deliberate content overlap between the two,
 * client-confirmed 2026-09-02 (see docs/CHANGELOG.md). The client later
 * concluded تازه‌ها and مقالات were showing the same thing twice with no
 * real distinction, so تازه‌ها's grid was removed entirely (2026-09-07)
 * and this section — renamed to make its "recent articles" role
 * explicit — now sits directly under the hero instead, taking over that
 * position. No exclusion against the hero above (same
 * accepted-duplication reasoning as before, 2026-09-02).
 *
 * `report` exclusion added 2026-09-05 (Phase 4, Technical Scoping Plan):
 * this section specifically must NOT show reports — Farhad relayed the
 * client's instruction that موضوعات/مقالات and گزارش are two separate
 * feeds, reports only ever belong in their own homepage section and
 * archive.
 *
 * `shcore_is_selected` (ترجمه) exclusion added 2026-09-27, same
 * reasoning: a ترجمه-flagged post was appearing here too, not just in
 * its own section. Scoped to this section only (not topic archives,
 * search, or Most Viewed), per Farhad's explicit confirmation.
 *
 * اطلاعیه spotlight tile added 2026-09-07 (Phase 11, client-requested —
 * see docs/CHANGELOG.md): the latest اطلاعیه‌ها occupy this grid's own
 * visually-leftmost slot (template-parts/cards/announcement-
 * spotlight.php). Article count drops from 6 to 5 whenever a spotlight
 * actually renders, so the grid stays a clean, gap-free 3x2 — falls
 * back to 6 (the original count, no tile) on the rare chance there are
 * zero announcements, so the grid is never short a row for no visible
 * reason.
 *
 * Tile height corrected same day (still Phase 11): originally spanned
 * both grid rows showing only the single latest اطلاعیه, which Farhad
 * flagged from a live screenshot as leaving the tile mostly empty —
 * far more height than one short announcement's text needs, making the
 * whole homepage read as unusually long. Changed to a single-row-height
 * tile (matching one article card, not two) showing the 3 latest
 * اطلاعیه‌ها instead of 1 — the newest rendered prominently, the other 2
 * smaller, so the tile is naturally full rather than empty. Article
 * count adjusted 4 → 5 to match: the tile now occupies 1 of the grid's
 * 6 cells instead of 2, so 5 articles (not 4) fill the rest with no
 * gap.
 */
$announcement_args  = array(
	'post_type'      => 'announcement',
	/*
	 * 3 -> 5, 2026-09-21: client feedback (relayed by Farhad,
	 * annotated screenshot) that the tile looked "a little empty" —
	 * visible leftover space below the 3rd item. announcement-
	 * spotlight.php's own $rest slice raised 2 -> 4 to match (1
	 * featured + 4 compact = 5 total).
	 */
	'posts_per_page' => 5,
	'orderby'        => 'date',
	'order'          => 'DESC',
);
$announcement_query = new WP_Query( \SholaCore\Language::add_language_filter( $announcement_args ) );
$has_spotlight      = $announcement_query->have_posts();

/*
 * گزیده‌ها (Editor's Picks) panel — replaces پربازدیدترین (Most Viewed)
 * in this one homepage slot, 2026-10-01, per Farhad's explicit request
 * after reviewing the live homepage: this column should show content
 * the editorial committee curates, not an analytics ranking. The Most
 * Viewed *mechanism* (SholaCore\View_Counter, shcore_view_count) is
 * untouched and still powers single.php's article-sidebar panel and
 * taxonomy-topic.php's پرخواننده‌ترین sort tab — Farhad was explicit
 * that only this one slot's content source changes, nothing else. See
 * SholaCore\Post_Types' `editors_pick` CPT registration docblock for
 * the full feature history.
 */
$editors_picks_args  = array(
	'post_type'           => 'editors_pick',
	'posts_per_page'      => 5,
	'orderby'             => 'date',
	'order'               => 'DESC',
	'ignore_sticky_posts' => true,
	'no_found_rows'       => true,
);
$editors_picks_query = new WP_Query( \SholaCore\Language::add_language_filter( $editors_picks_args ) );
$has_editorspicks    = $editors_picks_query->have_posts();

/*
 * 6 -> 4, 2026-09-26: Farhad's explicit ask. No longer tied to the
 * spotlight/Most Viewed column's height (that gap-matching will be
 * revisited once Most Viewed moves to the گزارش section).
 */
$articles_count = 4;

$articles_args = array(
	'post_type'           => 'post',
	'posts_per_page'      => $articles_count,
	'orderby'             => 'date',
	'order'               => 'DESC',
	/*
	 * ignore_sticky_posts => true — added 2026-09-25 (see $hero_query's
	 * own comment above for the full reasoning). Matters even more here
	 * than for the hero: WP_Query's native sticky-post handling
	 * force-prepends sticky posts *before* this query's own tax_query
	 * exclusion is applied to them, so a گزارش post marked sticky could
	 * bypass the "no reports here" rule entirely and appear in تازه‌ترین
	 * مقاله‌ها — exactly the kind of cross-section mixing Farhad relayed
	 * as client-reported "confusion between the sections."
	 */
	'ignore_sticky_posts' => true,
	'tax_query'           => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- small, single-term taxonomy, not a scale concern.
		array(
			'taxonomy' => 'report',
			'field'    => 'slug',
			'terms'    => 'reports',
			'operator' => 'NOT IN',
		),
	),
	/*
	 * Exclude ترجمه-flagged posts, 2026-09-27: Farhad reported a post
	 * marked "نمایش در ترجمه" showing in both مقالات and ترجمه at once
	 * — same "two homepage sections showing the same post" confusion
	 * گزارش's own exclusion above already solves, just never applied
	 * to this newer flag. Scoped to this section only, per Farhad's
	 * explicit confirmation — topic archives, search, and Most Viewed
	 * are untouched. `NOT EXISTS OR != '1'` (not a plain `!=`) because
	 * a post that never had this checkbox touched at all has no
	 * `shcore_is_selected` row yet; a plain `!=` would wrongly exclude
	 * those too.
	 */
	'meta_query'          => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- small, bounded flag, same pattern as shola_get_selected_query()'s own meta_key query.
		'relation' => 'OR',
		array(
			'key'     => 'shcore_is_selected',
			'compare' => 'NOT EXISTS',
		),
		array(
			'key'     => 'shcore_is_selected',
			'value'   => '1',
			'compare' => '!=',
		),
	),
);
$articles_query = new WP_Query( \SholaCore\Language::add_language_filter( $articles_args ) );

$grid_cards_classes = 'grid-cards';
if ( $has_spotlight ) {
	$grid_cards_classes .= ' grid-cards--with-spotlight';
}
if ( $has_editorspicks ) {
	$grid_cards_classes .= ' grid-cards--with-editorspicks';
	if ( ! $has_spotlight ) {
		$grid_cards_classes .= ' grid-cards--ep-only';
	}
}
?>

<?php if ( $articles_query->have_posts() ) : ?>
	<section class="sect-cream sect" aria-label="<?php esc_attr_e( 'تازه‌ترین مقاله‌ها', 'shola-jawid' ); ?>">
		<div class="wrap">
			<div class="section-head row-between<?php echo $has_spotlight ? ' section-head--with-spotlight' : ''; ?>">
				<div class="kicker-row">
					<p class="section-marker"></p>
					<h2 class="h-section"><?php esc_html_e( 'مقالات', 'shola-jawid' ); ?></h2>
				</div>
				<a class="link-more" href="<?php echo esc_url( shola_get_section_url( '/topics/' ) ); ?>"><?php esc_html_e( 'همهٔ مقالات', 'shola-jawid' ); ?> <span class="arr"><?php echo esc_html( shola_link_more_arrow() ); ?></span></a>
			</div>
			<div class="<?php echo esc_attr( $grid_cards_classes ); ?>">
				<?php
				if ( $has_spotlight ) {
					get_template_part(
						'template-parts/cards/announcement-spotlight',
						null,
						array( 'posts' => $announcement_query->posts )
					);
				}
				if ( $has_editorspicks ) {
					get_template_part(
						'template-parts/cards/editors-picks-panel',
						null,
						array( 'posts' => $editors_picks_query->posts )
					);
				}
				/*
				 * Hard cap enforced again here with an explicit counter, on
				 * top of the query's own `posts_per_page => $articles_count`
				 * above — added 2026-09-19 after Farhad confirmed live (on
				 * the production site, not reproducible locally) that this
				 * grid rendered 9 article cards instead of 6. Same
				 * unexplained live-environment behavior already documented
				 * and worked around for گزیده‌ها below (its own
				 * `$selected_shown` counter, 2026-09-16) — this query is
				 * also a plain WP_Query with a SQL LIMIT that has no code
				 * path to return more rows than `posts_per_page`, so this
				 * loop no longer trusts the query's own result count either.
				 */
				$articles_shown = 0;
				while ( $articles_query->have_posts() && $articles_shown < $articles_count ) :
					$articles_query->the_post();
					get_template_part(
						'template-parts/cards/card',
						null,
						array(
							'post' => get_post(),
							'type' => 'article',
						)
					);
					++$articles_shown;
				endwhile;
				wp_reset_postdata();
				?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php
/*
 * تراکت (Leaflet) homepage teaser — added 2026-09-17, per Farhad relaying
 * the client's request to surface the single latest leaflet/banner/poster
 * upload directly below پرخواننده‌ترین (Most Viewed, embedded in the
 * تازه‌ترین مقالات section just above — not a separate top-level section
 * of its own, confirmed by re-reading that section's actual markup before
 * picking this insertion point rather than assuming). Not a grid, not
 * multiple thumbnails — exactly one image, matching the client's spec.
 *
 * Solid `--ink`, not `--winston-red` — Farhad's explicit call (2026-09-17):
 * گزیده‌ها (just above این‌طرف‌تر in the homepage, main.css §11) already
 * spends this site's one deliberately-rationed crimson accent on a solid
 * background; stacking a second solid-crimson section directly beneath it
 * would spend that same "loud, meaningful accent" budget twice on one
 * page. `--ink` (near-black, one of the same eleven locked tokens) gives
 * this section its own strong, distinct weight without competing with
 * گزیده‌ها for the same visual signal.
 *
 * Redesigned 2026-09-17 (same day) into a single centered, stacked
 * "spotlight" composition (kicker, title, conditional caption, image,
 * CTA — all on one center line) at every breakpoint, no side-by-side
 * variant at desktop, after Farhad flagged the original side-by-side
 * layout as reading unfinished. The `.kicker-row` wrapper around
 * `.section-marker` was missing here (present in every other homepage
 * section) — that was the actual cause of the "stray empty box" Farhad
 * saw above the heading, not a missing design element. Image capped to
 * a centered 560px max-width (main.css) rather than the full `.wrap`,
 * so it stays a compact spotlight and doesn't out-scale گزیده‌ها's own
 * grid directly above it. Kicker dash switched from this section's old
 * `--paper` override back to the sitewide default `--winston-red` —
 * legible here because this section's background is `--ink`, not
 * `--winston-red` like گزیده‌ها, so it can carry the "sparing accent"
 * without a second solid-crimson background.
 */
$leaflet_teaser_query = shola_get_leaflets_query( array( 'posts_per_page' => 1 ) );
?>
<?php if ( $leaflet_teaser_query->have_posts() ) : ?>
	<?php
	$leaflet_teaser_query->the_post();
	$leaflet_teaser_thumb_id = get_post_thumbnail_id();
	$leaflet_teaser_full     = wp_get_attachment_image_url( $leaflet_teaser_thumb_id, 'full' );
	$leaflet_teaser_caption  = get_the_title();
	$leaflet_teaser_alt      = get_post_meta( $leaflet_teaser_thumb_id, '_wp_attachment_image_alt', true ) ?: $leaflet_teaser_caption;
	// توضیحات — see page-leaflets.php's matching comment on $leaflet_description.
	$leaflet_teaser_description = trim( wp_strip_all_tags( get_the_content() ) );
	?>
	<section class="sect-leaflet-teaser sect" aria-label="<?php esc_attr_e( 'تراکت', 'shola-jawid' ); ?>">
		<div class="wrap leaflet-teaser">
			<div class="leaflet-teaser-body">
				<div class="kicker-row">
					<p class="section-marker"></p>
					<h2 class="h-section"><?php esc_html_e( 'تراکت', 'shola-jawid' ); ?></h2>
				</div>
			</div>
			<?php
			/*
			 * Single-image lightbox mode — added 2026-09-17. Same
			 * `data-leaflet-trigger` main.js hooks onto for the archive
			 * page, but with no `data-leaflet-index`: main.js reads this
			 * link's own `data-leaflet-*` attributes instead of looking up
			 * a page-wide JSON dataset, and hides the prev/next controls,
			 * since there is only ever this one image in this context —
			 * Farhad's explicit call, matching Part 1's own "single latest
			 * entry, not a mini-gallery" homepage spec. href is still the
			 * full-size image file — the same no-JS fallback as the
			 * archive page.
			 */
			?>
			<a href="<?php echo esc_url( $leaflet_teaser_full ); ?>" class="leaflet-teaser-media" aria-label="<?php the_title_attribute(); ?>" data-leaflet-trigger data-leaflet-image="<?php echo esc_url( $leaflet_teaser_full ); ?>" data-leaflet-date="<?php echo esc_attr( get_the_date() ); ?>" data-leaflet-caption="<?php echo esc_attr( $leaflet_teaser_caption ); ?>" data-leaflet-description="<?php echo esc_attr( $leaflet_teaser_description ); ?>" data-leaflet-alt="<?php echo esc_attr( $leaflet_teaser_alt ); ?>">
				<?php
				// See template-parts/leaflets/leaflet-item.php's own comment:
				// shola_get_leaflets_query() already excludes leaflets with no
				// featured image, so shola_get_featured_image()'s generic
				// fallback path is unreachable here.
				echo shola_get_featured_image( get_post(), 'full', array( 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- shola_get_featured_image() escapes internally.
				?>
			</a>
			<a class="link-more" href="<?php echo esc_url( shola_get_section_url( '/leaflets/' ) ); ?>"><?php esc_html_e( 'مشاهدهٔ آرشیو تراکت‌ها', 'shola-jawid' ); ?> <span class="arr"><?php echo esc_html( shola_link_more_arrow() ); ?></span></a>
		</div>
	</section>
	<?php
	/*
	 * nav => false — this lightbox is always exactly one image (the
	 * single latest تراکت, per Part 1's own homepage spec), so prev/next
	 * controls have nothing to do here and must not exist in the DOM at
	 * all, not just be hidden. Fixed 2026-09-17 — see lightbox.php's own
	 * docblock for the full reasoning.
	 */
	get_template_part( 'template-parts/leaflets/lightbox', null, array( 'nav' => false ) );
	?>
<?php endif; ?>
<?php wp_reset_postdata(); ?>

<?php
/*
 * گزارش (Reports) — a dedicated `report` taxonomy (Phase B, 2026-08-25,
 * originally a `post_tag`; converted 2026-09-05 after Farhad found the
 * client couldn't discover the free-text tag field as a way to mark a
 * report — see class-taxonomies.php's `report` registration for the
 * full reasoning). card.php, same anatomy as مقالات (full article
 * cards, dek/byline) — these are normal posts, not documents. Hidden
 * entirely when empty (no heading, no empty grid), same have_posts()
 * guard every other section on this page already uses — not a new
 * empty-state pattern.
 *
 * «همهٔ گزارش‌ها» link added 2026-09-04, once page-reports.php gave this
 * section somewhere to actually point to — every other homepage section
 * with a "see all" link already had one; this was the one exception,
 * for the same reason it had no archive at all until now.
 *
 * $has_reports captured 2026-09-08 (Phase 16, اسناد حزب reorder): this
 * section's own background (plain/paper) is now نشریات's immediate
 * neighbor whenever گزارش actually has content — but گزارش hides
 * entirely when empty, in which case تازه‌ترین مقالات's cream band
 * becomes نشریات's real neighbor instead. Captured once, before the
 * loop below consumes `have_posts()`, so نشریات's own section tag
 * (further down this file) can pick cream vs. plain correctly for
 * whichever case is actually true, instead of a background hardcoded
 * for only one of the two.
 *
 * `posts_per_page`: 6 -> 4 (2026-09-18) -> 6 (2026-10-02). Originally
 * lowered to 4 at Farhad's explicit ask, back when this section was a
 * static grid and a hard cap kept it from growing taller than its
 * neighbors. Raised back to 6 — matching مقالات's and گزیده‌ها's own
 * cap, and the original spec doc's number (docs/SPEC_GAPS_TODO.md, A2)
 * — once this became a carousel (2026-10-02): extra items now scroll
 * instead of wrapping into extra grid rows, so the original height
 * concern no longer applies, and Farhad asked directly for at least 6
 * cards in the rotation.
 */
$reports_args  = array(
	'post_type'           => 'post',
	'posts_per_page'      => 6,
	'orderby'             => 'date',
	'order'               => 'DESC',
	'ignore_sticky_posts' => true, // See $articles_query's own comment above for why.
	'tax_query'           => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- small, single-term taxonomy, not a scale concern.
		array(
			'taxonomy' => 'report',
			'field'    => 'slug',
			'terms'    => 'reports',
		),
	),
);
$reports_query = new WP_Query( \SholaCore\Language::add_language_filter( $reports_args ) );
$has_reports   = $reports_query->have_posts();
?>
<?php if ( $has_reports ) : ?>
	<?php
	/*
	 * Full-bleed .sect-cream, not the plain/paper background this
	 * section used before — Farhad's explicit ask (2026-10-02) for "a
	 * slightly creamier background" once he saw the carousel live on
	 * plain white. Same class/pattern تازه‌ترین مقاله‌ها already uses
	 * (.sect-cream + an inner .wrap for the actual content), so this is
	 * a structural change, not just a color swap: the <section> itself
	 * is now full-bleed with its own wrap div, matching that section's
	 * markup shape instead of wrap+sect combined directly on the
	 * <section> as before.
	 *
	 * نشریات right after this one (front-page.php, further down) picks
	 * its own background via `$has_reports ? 'sect-cream' : ''` — that
	 * ternary existed specifically so two cream sections never sit back
	 * to back; it still does exactly that job now that گزارش itself is
	 * cream (نشریات flips to plain whenever گزارش has content, same as
	 * before, just inverted from this section's new default).
	 */
	?>
	<section class="sect-cream sect" aria-label="<?php echo esc_attr( shola_get_label( 'home_reports_heading' ) ); ?>">
		<div class="wrap">
			<div class="section-head row-between">
				<div class="kicker-row">
					<p class="section-marker"></p>
					<h2 class="h-section"><?php echo esc_html( shola_get_label( 'home_reports_heading' ) ); ?></h2>
				</div>
				<?php
				/*
				 * Carousel nav arrows, added 2026-10-02 — client-requested
				 * "creative" treatment for گزارش specifically (relayed by
				 * Farhad: all the article-shaped homepage sections felt too
				 * similar). Sits beside the existing «همهٔ گزارش‌ها» link, per
				 * Farhad's explicit placement ask. Plain <button>s with
				 * data-reports-dir, wired up in main.js
				 * (reportsCarouselTrack) — inert without JS, same as the
				 * library-shelf/filmstrip arrows elsewhere on this site; the
				 * track itself is a native horizontally-scrollable row
				 * (assets/css/main.css, .reports-carousel-track), so it's
				 * fully usable by touch/trackpad/keyboard with JS disabled,
				 * just without the auto-advance and these two buttons.
				 *
				 * Icon directions swapped 2026-10-02 — Farhad caught live
				 * that the two chevrons pointed at each other instead of
				 * outward (a visual mistake independent of which button
				 * does what; data-reports-dir/aria-label on each button are
				 * unchanged, only the glyph each one shows).
				 */
				?>
				<div class="section-head-actions">
					<a class="link-more" href="<?php echo esc_url( shola_get_section_url( '/reports/' ) ); ?>"><?php esc_html_e( 'همهٔ گزارش‌ها', 'shola-jawid' ); ?> <span class="arr"><?php echo esc_html( shola_link_more_arrow() ); ?></span></a>
					<div class="carousel-nav" role="group" aria-label="<?php esc_attr_e( 'پیمایش گزارش‌ها', 'shola-jawid' ); ?>">
						<button type="button" class="carousel-nav-btn" data-reports-dir="1" aria-label="<?php esc_attr_e( 'گزارش‌های قدیمی‌تر', 'shola-jawid' ); ?>">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
						</button>
						<button type="button" class="carousel-nav-btn" data-reports-dir="-1" aria-label="<?php esc_attr_e( 'گزارش‌های جدیدتر', 'shola-jawid' ); ?>">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
						</button>
					</div>
				</div>
			</div>
			<?php
			/*
			 * .reports-carousel-track replaces .grid-cards here specifically
			 * (every other homepage section keeps its plain grid untouched) —
			 * a native `overflow-x: auto` + `scroll-snap-type` row, not a
			 * transform/clone-based slider: same technique already proven on
			 * this site for .library-shelf-track and the تراکت filmstrip
			 * (main.js), chosen again here for consistency and because it's
			 * usable with JS disabled (plain touch/trackpad scroll) without
			 * needing two separate layouts gated behind a JS-added class.
			 * main.js only adds the auto-advance timer, pause-on-hover/focus,
			 * and the two nav buttons above — all pure enhancement.
			 */
			?>
			<div class="reports-carousel-track" data-reports-carousel>
				<?php
				/*
				 * Same defensive hard-cap counter as تازه‌ترین مقاله‌ها's own
				 * loop above (added 2026-09-19) and گزیده‌ها's `$selected_shown`
				 * (2026-09-16) — this section shares the identical
				 * WP_Query-with-a-SQL-LIMIT pattern that has twice now shown
				 * more rows than `posts_per_page` on the live production site,
				 * so it gets the same belt-and-suspenders fix pre-emptively
				 * rather than waiting for Farhad to hit the same bug here too.
				 */
				$reports_shown = 0;
				while ( $reports_query->have_posts() && $reports_shown < 6 ) :
					$reports_query->the_post();
					get_template_part(
						'template-parts/cards/card',
						null,
						array(
							'post' => get_post(),
							'type' => 'article',
						)
					);
					++$reports_shown;
				endwhile;
				wp_reset_postdata();
				?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php
/*
 * شمارهٔ جاری — one card per publication (شعله جاوید, جهان برای فتح),
 * each showing that publication's own latest issue, side by side.
 * Previously a single card for the single latest issue across both
 * publications combined (whichever one happened to publish more
 * recently) — Farhad relayed the client's correction, 2026-09-02: these
 * are two distinct, both-still-publishing publications from the same
 * organization, and readers need to see both, not just whichever one
 * happened to be newest.
 */
/*
 * `parent => 0` added 2026-09-03: this ran unscoped from 2026-08-31
 * until the دوره (period) sub-terms existed (2026-09-02) with no
 * visible bug, since `publication` only had 2 (top-level) terms then —
 * once seed_publication_periods() added the 8 دوره child terms, this
 * silently started looping over *those* too, showing a card for every
 * دوره that had at least one issue instead of one card per publication.
 * Farhad caught it live: 4-5 cards instead of 2.
 */
$publication_terms = get_terms(
	array(
		'taxonomy'   => 'publication',
		'parent'     => 0,
		'hide_empty' => false,
	)
);
$publication_terms = ( $publication_terms && ! is_wp_error( $publication_terms ) ) ? $publication_terms : array();

/*
 * get_terms() defaults to alphabetical order, which happens to sort
 * "جهان برای فتح" ahead of "شعله جاوید" (ج before ش) — Farhad flagged
 * this as backwards, 2026-09-02: شعله جاوید is this organization's
 * main/flagship publication and needs to lead. Stable-sorts
 * 'shola-jawid' to the front rather than hardcoding a fixed two-item
 * order, so a future third publication term still appears (just after
 * these two, in whatever order get_terms() already gave it) instead of
 * silently disappearing from this section.
 */
usort(
	$publication_terms,
	function ( $a, $b ) {
		if ( 'shola-jawid' === $a->slug ) {
			return -1;
		}
		if ( 'shola-jawid' === $b->slug ) {
			return 1;
		}
		return 0;
	}
);

$current_issues = array();
foreach ( $publication_terms as $pub_term ) {
	$pub_issue_args  = array(
		'post_type'      => 'issue',
		'posts_per_page' => 1,
		'orderby'        => 'date',
		'order'          => 'DESC',
		'tax_query'      => array(
			array(
				'taxonomy' => 'publication',
				'field'    => 'term_id',
				'terms'    => $pub_term->term_id,
			),
		),
	);
	$pub_issue_query = new WP_Query( \SholaCore\Language::add_language_filter( $pub_issue_args ) );
	if ( $pub_issue_query->have_posts() ) {
		$current_issues[] = array(
			'term'  => $pub_term,
			'issue' => $pub_issue_query->posts[0],
		);
	}
}
?>
<?php if ( $current_issues ) : ?>
	<?php
	/*
	 * شمارهٔ جاری reordered ahead of انتشارات حزب, 2026-08-24 (Phase A,
	 * client-approved).
	 *
	 * aria-label corrected from "شمارهٔ جاری و کتابخانه" to just
	 * "شمارهٔ جاری", Phase B (2026-08-24, see docs/CHANGELOG.md) — this
	 * section has only ever contained شمارهٔ جاری content; کتابخانه is
	 * (and always was) a fully separate section elsewhere in this file,
	 * confirmed before this reorder rather than assumed. The combined
	 * label was stale/inaccurate, not a sign the two needed splitting
	 * apart.
	 *
	 * Heading/aria-label retitled "شمارهٔ جاری" → "نشریات", 2026-09-05
	 * (Phase 4, Technical Scoping Plan) — text only, per Farhad: "همه‌چیز
	 * خوب است، همین‌طور که هست باقی بماند" for everything else about this
	 * section (query, layout, position relative to انتشارات حزب below).
	 *
	 * Background made dynamic, 2026-09-08 (Phase 16, اسناد حزب reorder —
	 * see this file's top docblock and docs/CHANGELOG.md): this section's
	 * background has always been chosen based on whichever section sits
	 * directly above it, so two cream bands never sit back to back.
	 * Originally: plain when گزارش (itself plain) has content, cream when
	 * گزارش is empty and تازه‌ترین مقالات's cream band becomes the real
	 * neighbor instead. Inverted 2026-10-02 when گزارش itself switched to
	 * `.sect-cream` (Farhad's "creamier background" ask for the new
	 * carousel) — the two outcomes are the same logic as always, just
	 * swapped, since the neighbor's own color flipped. `$has_reports`
	 * (captured above, before گزارش's own loop consumes it) still picks
	 * correctly for whichever is actually true, rather than a background
	 * hardcoded for only one of the two.
	 */
	?>
	<section class="<?php echo $has_reports ? '' : 'sect-cream'; ?> sect" aria-label="<?php esc_attr_e( 'نشریات', 'shola-jawid' ); ?>">
		<div class="wrap">
			<div class="section-head">
				<div class="kicker-row">
					<p class="section-marker"></p>
					<h2 class="h-section"><?php esc_html_e( 'نشریات', 'shola-jawid' ); ?></h2>
				</div>
			</div>

			<div class="current-issues">
				<?php
				$shola_current_issues_lang = \SholaCore\Language::current();
				foreach ( $current_issues as $current_issue_entry ) :
					$pub_term     = $current_issue_entry['term'];
					$issue        = $current_issue_entry['issue'];
					$issue_number = get_post_meta( $issue->ID, 'shcore_issue_number', true );
					$pdf_id       = (int) get_post_meta( $issue->ID, 'shcore_pdf_id', true );
					$pdf_size     = shola_get_pdf_size( $pdf_id );
					$pdf_url      = $pdf_id ? wp_get_attachment_url( $pdf_id ) : '';
					/*
					 * Reads the issue's real `publication` term now
					 * (spec-audit gap B8b, 2026-10-01) instead of the old
					 * free-text `shcore_volume` field, which had silently
					 * drifted out of sync with the real term on 5 of 11
					 * published issues — see docs/CHANGELOG.md for the
					 * specifics. $period_term->parent check excludes the
					 * (rare) case where an issue is tagged with the
					 * top-level publication term itself rather than one of
					 * its دوره children — that's not a "دوره" to display,
					 * it'd just repeat $pub_term->name from the heading
					 * above.
					 */
					$period_terms  = get_the_terms( $issue->ID, 'publication' );
					$period_term   = ( $period_terms && ! is_wp_error( $period_terms ) ) ? reset( $period_terms ) : false;
					$volume        = ( $period_term && $period_term->parent ) ? shola_get_term_label( $period_term, $shola_current_issues_lang ) : '';
					$pub_term_link = shola_build_term_link_for_lang( $pub_term, $shola_current_issues_lang );
					$pub_term_link = $pub_term_link ? $pub_term_link : get_term_link( $pub_term );
					?>
					<div class="issue-hero issue-hero--embedded">

						<a href="<?php echo esc_url( get_permalink( $issue ) ); ?>" class="issue-cover reveal" aria-label="<?php echo esc_attr( get_the_title( $issue ) ); ?>">
							<?php echo shola_get_featured_image( $issue, 'shola_issue_cover', array( 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- shola_get_featured_image() escapes internally. ?>
						</a>

						<div class="reveal">
							<h3 class="h-page"><a href="<?php echo esc_url( get_permalink( $issue ) ); ?>" class="link-quiet"><?php echo esc_html( shola_get_term_label( $pub_term, $shola_current_issues_lang ) ); ?></a></h3>
							<p class="dek mt-sm"><?php echo esc_html( shola_trim_excerpt( $issue, 30 ) ); ?></p>
							<dl class="issue-meta">
								<?php if ( $issue_number ) : ?>
									<dt><?php esc_html_e( 'شماره', 'shola-jawid' ); ?></dt>
									<dd><?php echo esc_html( $issue_number ); ?></dd>
								<?php endif; ?>
								<?php if ( $volume ) : ?>
									<dt><?php esc_html_e( 'دوره', 'shola-jawid' ); ?></dt>
									<dd><?php echo esc_html( $volume ); ?></dd>
								<?php endif; ?>
								<dt><?php esc_html_e( 'تاریخ نشر', 'shola-jawid' ); ?></dt>
								<dd><time datetime="<?php echo esc_attr( shola_get_iso_datetime( $issue ) ); ?>"><?php echo esc_html( get_the_date( '', $issue ) ); ?></time></dd>
								<?php if ( $pdf_id ) : ?>
									<dt><?php esc_html_e( 'فایل PDF', 'shola-jawid' ); ?></dt>
									<dd lang="en"><?php echo esc_html( $pdf_size ? $pdf_size : 'PDF' ); ?></dd>
								<?php endif; ?>
							</dl>
							<div class="row mt-sm">
								<?php
								/*
								 * href fixed 2026-10-02 (spec-audit gap #33): this
								 * button's own label ("دریافت" = "get/download")
								 * promised a download but linked to the issue's
								 * permalink — the same destination the cover image
								 * and title right above it already go to, not the
								 * PDF. Now points straight at the real PDF file
								 * with `download`, matching the working "دریافت
								 * PDF" button on single-issue.php itself. Falls
								 * back to the permalink (not a dead `#`) on the
								 * rare issue with no PDF attached yet, since this
								 * button sits beside otherwise-working content.
								 */
								?>
								<a class="btn btn-sm btn-primary" <?php echo $pdf_url ? 'href="' . esc_url( $pdf_url ) . '" download' : 'href="' . esc_url( get_permalink( $issue ) ) . '"'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- esc_url() already applied in both branches; the rest is a static string, not user input. ?>><?php esc_html_e( 'دریافت شماره', 'shola-jawid' ); ?></a>
								<a class="btn btn-sm btn-ghost" href="<?php echo esc_url( $pub_term_link ); ?>"><?php esc_html_e( 'آرشیو شماره‌ها', 'shola-jawid' ); ?></a>
							</div>
						</div>

					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php
/*
 * ترجمه (Translation, renamed from گزیده‌ها/Selected 2026-09-27 — client
 * decision, relayed by Farhad, repurposing this existing mechanism
 * instead of a new CPT) — added 2026-09-16, per Farhad relaying the
 * client's request for a curated homepage section (the client's own word
 * at the time, "گزیده‌ها"). Flag is `shcore_is_selected`, a dedicated
 * postmeta checkbox in its own "ترجمه" sidebar box (class-meta-fields.php)
 * — unchanged by the rename: same meta key, same query, same ordering,
 * same cap, same edit_post-only permission. Two new plain-text fields
 * (نویسنده اصلی / مترجم) were added to that same box alongside the rename
 * — see class-meta-fields.php's render_selected_metabox() docblock.
 * See shola_get_selected_query() (inc/template-tags.php) for the full
 * history: this originally reused WordPress's native Sticky Post flag,
 * switched to a custom field same-session once Farhad found live that
 * Sticky's checkbox is gated behind a WordPress core capability
 * (`edit_others_posts`) his test account didn't have, and asked for the
 * feature to not be role-restricted. Scoped to `post` only (articles +
 * reports), matching the reference design (plain article cards, no
 * publication-specific fields).
 *
 * Placed directly after نشریات, per Farhad's explicit instruction. Solid
 * `--winston-red` background (main.css §11, `.sect-selected`) — originally
 * `--stone`, changed same day once Farhad asked for "brighter/vibrant"
 * instead of the muted gray — is a deliberate break from the cream/tint
 * alternation the surrounding shelves use, so this section reads as its
 * own distinct block rather than one more shelf in the same rhythm — see
 * the updated note on انتشارات حزب's own background comment just below,
 * now that this section (not نشریات) is its real neighbor above.
 *
 * Capped at 6 on the homepage, this site's usual homepage-shelf limit
 * (see انتشارات حزب's own `posts_per_page` comment below); the full,
 * paginated list lives at /selected/ (page-selected.php).
 */
$selected_query = shola_get_selected_query( array( 'posts_per_page' => 6 ) );
?>
<?php if ( $selected_query->have_posts() ) : ?>
	<section class="sect-selected sect" aria-label="<?php esc_attr_e( 'ترجمه', 'shola-jawid' ); ?>">
		<div class="wrap">
			<div class="section-head row-between">
				<div class="kicker-row">
					<p class="section-marker"></p>
					<h2 class="h-section"><?php esc_html_e( 'ترجمه', 'shola-jawid' ); ?></h2>
				</div>
				<a class="link-more" href="<?php echo esc_url( shola_get_section_url( '/selected/' ) ); ?>"><?php esc_html_e( 'همهٔ ترجمه‌ها', 'shola-jawid' ); ?> <span class="arr"><?php echo esc_html( shola_link_more_arrow() ); ?></span></a>
			</div>
			<div class="selected-list">
				<?php
				/*
				 * Hard cap enforced again here with an explicit counter, on
				 * top of the query's own `posts_per_page => 6` above —
				 * added 2026-09-16 after Farhad confirmed live that
				 * flagging a 7th article rendered all 7 on the homepage
				 * despite that arg. Root cause not reproducible locally
				 * (this query is a plain WP_Query with a SQL LIMIT, which
				 * has no code path that returns more rows than
				 * `posts_per_page`), so this loop no longer trusts the
				 * query's own result count and instead stops rendering
				 * after the 6th row unconditionally, whatever the live
				 * environment's actual behavior turns out to be.
				 */
				$selected_shown = 0;
				while ( $selected_query->have_posts() && $selected_shown < 6 ) :
					$selected_query->the_post();
					get_template_part( 'template-parts/cards/selected-row', null, array( 'post' => get_post() ) );
					++$selected_shown;
				endwhile;
				wp_reset_postdata();
				?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php
/*
 * انتشارات حزب (Party Publications) — the party's own books/booklets.
 * Corrected 2026-09-02 (Farhad relaying a client correction): this
 * section carried the right Persian heading from the start, but was
 * actually querying `issue` (نشریه — periodical شعله جاوید/جهان برای
 * فتح numbers), which the client identified as a distinct, wrongly-
 * merged content type — see shola-core\Post_Types' docblock on the new
 * `party_publication` CPT this now queries instead. issue-card.php, not
 * card.php: structurally distinct anatomy (portrait cover, box-shadow,
 * no dek/byline) confirmed in docs/CHANGELOG.md Phase 1.2 — not a
 * variant of the article card, and already post-type-agnostic so it
 * needed no changes to work here. .issue-grid, the same shelf-density
 * wrapper class taxonomy-publication.php already uses (1 col mobile ->
 * 3 -> 4 -> 5 col desktop), not .grid-cards.
 *
 * Reordered to appear after شمارهٔ جاری (was before it), 2026-08-24
 * (Phase A, client-approved) — see docs/CHANGELOG.md. .sect-tint
 * unchanged; still distinct from موضوعات's paper band directly below.
 * Immediate neighbor above was نشریات's cream/plain band until
 * 2026-09-16, when گزیده‌ها (solid `--winston-red`, see its own comment
 * just above) was inserted directly ahead of this section — .sect-tint's
 * pale pink still reads as clearly distinct from that solid crimson band,
 * so no change needed here.
 *
 * `posts_per_page` raised 5 -> 6, 2026-09-18: Farhad's explicit ask to
 * match this section's new fixed 6-column desktop grid (main.css,
 * .issue-grid, `min-width: 1000px`) — a hard cap, same as the previous
 * 5, not a coincidental number: WP_Query's `posts_per_page` can never
 * return more than this regardless of how much real content exists, so
 * this row can never overflow past 6 cards. The full archive at
 * /party-publications/ is unaffected — this only limits the homepage
 * teaser.
 */
$party_publications_args  = array(
	'post_type'      => 'party_publication',
	'posts_per_page' => 6,
	'orderby'        => 'date',
	'order'          => 'DESC',
);
$party_publications_query = new WP_Query( \SholaCore\Language::add_language_filter( $party_publications_args ) );
?>
<?php if ( $party_publications_query->have_posts() ) : ?>
	<section class="sect-tint sect" aria-label="<?php esc_attr_e( 'انتشارات حزب', 'shola-jawid' ); ?>">
		<div class="wrap">
			<div class="section-head row-between">
				<div class="kicker-row">
					<p class="section-marker"></p>
					<h2 class="h-section"><?php esc_html_e( 'انتشارات حزب', 'shola-jawid' ); ?></h2>
				</div>
				<a class="link-more" href="<?php echo esc_url( shola_get_section_url( '/party-publications/' ) ); ?>"><?php esc_html_e( 'همهٔ آثار', 'shola-jawid' ); ?> <span class="arr"><?php echo esc_html( shola_link_more_arrow() ); ?></span></a>
			</div>
			<div class="issue-grid">
				<?php
				/*
				 * Same defensive hard-cap counter as تازه‌ترین مقاله‌ها/
				 * گزارش/گزیده‌ها above (2026-09-19, 2026-09-16) — belt-and-
				 * suspenders against the same unexplained live-production
				 * behavior where a plain WP_Query with `posts_per_page`
				 * rendered more rows than its own LIMIT.
				 */
				$party_publications_shown = 0;
				while ( $party_publications_query->have_posts() && $party_publications_shown < 6 ) :
					$party_publications_query->the_post();
					get_template_part( 'template-parts/cards/issue-card', null, array( 'post' => get_post() ) );
					++$party_publications_shown;
				endwhile;
				wp_reset_postdata();
				?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php
/*
 * کتابخانه (Library) — added 2026-09-05 (Phase 4, Technical Scoping
 * Plan). The homepage previously had no Library section at all; this is
 * the general-library query (post_type=document, no collection filter)
 * that used to live right after مقالات under the "اسناد حزب" label —
 * moved here, relabeled to its accurate name, once اسناد حزب got its
 * own real section using its own real content type in that earlier
 * position. .sect-cream, same class that position's query previously
 * had, keeping background-band alternation intact against انتشارات
 * حزب's .sect-tint above.
 *
 * Directly below this section as of 2026-09-08 (Phase 16) is اسناد حزب
 * again — moved here from its earlier position further up the page
 * (see this file's top docblock) — not موضوعات anymore; still no clash,
 * since اسناد حزب's own .sect-tint differs from this section's cream.
 *
 * `posts_per_page` raised 5 -> 6, 2026-09-18, matching انتشارات حزب's
 * identical treatment above (fixed 6-column desktop grid, hard query
 * cap). Raised again 6 -> 10, 2026-09-21, once this section became the
 * horizontally-scrolling دارک "shelf" (main.css §33) instead of a fixed
 * 6-card grid — Farhad's explicit ask: with only 6 covers the shelf ran
 * out almost immediately when scrolling, not enough to actually browse.
 * The old "hard 6-column grid" reasoning no longer applies here (this
 * section isn't a wrapping grid anymore), so a higher count is safe —
 * انتشارات حزب/اسناد حزب keep their own 6-card grid cap unchanged.
 */
$library_documents_args  = array(
	'post_type'      => 'document',
	'posts_per_page' => 10,
	'orderby'        => 'date',
	'order'          => 'DESC',
);
$library_documents_query = new WP_Query( \SholaCore\Language::add_language_filter( $library_documents_args ) );
?>
<?php if ( $library_documents_query->have_posts() ) : ?>
	<?php
	/*
	 * Redesigned into a dark, cover-only "shelf" 2026-09-21, per client
	 * feedback (relayed by Farhad, with a reference screenshot) that this
	 * section, انتشارات حزب, and اسناد حزب all shared the same
	 * .issue-grid/.issue-card anatomy and read as one repeated pattern —
	 * see main.css §33 for the full reasoning (dark --ink background,
	 * cover-only cards, horizontal scroll shelf reusing the homepage
	 * hero's filmstrip interaction pattern). .sect-cream -> .sect-library;
	 * انتشارات حزب/اسناد حزب keep .sect-tint/.issue-grid untouched — this
	 * was Farhad's own explicit scoping, not a sitewide redesign.
	 */
	?>
	<section class="sect-library sect" aria-label="<?php echo esc_attr( shola_get_label( 'home_library_heading' ) ); ?>">
		<div class="wrap">
			<div class="section-head row-between">
				<div class="kicker-row">
					<p class="section-marker"></p>
					<h2 class="h-section"><?php echo esc_html( shola_get_label( 'home_library_heading' ) ); ?></h2>
				</div>
				<a class="link-more" href="<?php echo esc_url( shola_get_section_url( '/library/' ) ); ?>"><?php esc_html_e( 'همهٔ مجموعه‌ها', 'shola-jawid' ); ?> <span class="arr"><?php echo esc_html( shola_link_more_arrow() ); ?></span></a>
			</div>
			<div class="library-shelf">
				<div class="library-shelf-track">
					<?php
					/*
					 * Same defensive hard-cap counter as تازه‌ترین مقاله‌ها/
					 * گزارش/گزیده‌ها/انتشارات حزب above — see انتشارات حزب's
					 * own comment for the full reasoning. Cap raised 6 -> 10
					 * to match this query's own posts_per_page => 10 above.
					 */
					$library_documents_shown = 0;
					while ( $library_documents_query->have_posts() && $library_documents_shown < 10 ) :
						$library_documents_query->the_post();
						get_template_part( 'template-parts/cards/library-shelf-card', null, array( 'post' => get_post() ) );
						++$library_documents_shown;
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php
/*
 * اسناد حزب (Party Documents) — added 2026-09-05 (Phase 4, Technical
 * Scoping Plan), originally positioned right after گزارش. Moved to here
 * — directly above موضوعات, at the very bottom of the page's content
 * sections — 2026-09-08 (Phase 16), per Farhad relaying the client's
 * decision to lower this section's prominence relative to the other
 * homepage shelves (نشریات, انتشارات حزب, کتابخانه), which all moved up
 * a position as a result. Query/label/link unchanged — genuinely queries
 * `party_document`, matching its label (see the original 2026-09-05 note
 * this replaces for that history).
 *
 * .sect-tint unchanged: still distinct from کتابخانه's .sect-cream
 * directly above and موضوعات's plain band directly below, so
 * background-band alternation holds in this new position exactly as it
 * did in the old one.
 *
 * `posts_per_page` raised 4 -> 6, 2026-09-18, matching انتشارات حزب's
 * identical treatment above — see that section's own comment for the
 * full reasoning (fixed 6-column desktop grid, hard query cap so this
 * row can never overflow past 6 cards).
 */
$party_documents_args  = array(
	'post_type'      => 'party_document',
	'posts_per_page' => 6,
	'orderby'        => 'date',
	'order'          => 'DESC',
);
$party_documents_query = new WP_Query( \SholaCore\Language::add_language_filter( $party_documents_args ) );
?>
<?php if ( $party_documents_query->have_posts() ) : ?>
	<section class="sect-tint sect" aria-label="<?php echo esc_attr( shola_get_label( 'home_latest_documents_heading' ) ); ?>">
		<div class="wrap">
			<div class="section-head row-between">
				<div class="kicker-row">
					<p class="section-marker"></p>
					<h2 class="h-section"><?php echo esc_html( shola_get_label( 'home_latest_documents_heading' ) ); ?></h2>
				</div>
				<a class="link-more" href="<?php echo esc_url( shola_get_section_url( '/party-documents/' ) ); ?>"><?php esc_html_e( 'همهٔ اسناد', 'shola-jawid' ); ?> <span class="arr"><?php echo esc_html( shola_link_more_arrow() ); ?></span></a>
			</div>
			<div class="issue-grid">
				<?php
				/*
				 * Same defensive hard-cap counter as تازه‌ترین مقاله‌ها/
				 * گزارش/گزیده‌ها/انتشارات حزب above — see انتشارات حزب's
				 * own comment for the full reasoning.
				 */
				$party_documents_shown = 0;
				while ( $party_documents_query->have_posts() && $party_documents_shown < 6 ) :
					$party_documents_query->the_post();
					get_template_part( 'template-parts/cards/issue-card', null, array( 'post' => get_post() ) );
					++$party_documents_shown;
				endwhile;
				wp_reset_postdata();
				?>
			</div>
		</div>
	</section>
<?php endif; ?>

<section class="wrap sect" aria-label="<?php esc_attr_e( 'موضوعات', 'shola-jawid' ); ?>">
	<div class="section-head center">
		<div class="kicker-row">
			<p class="section-marker"></p>
			<h2 class="h-section"><?php echo esc_html( shola_get_label( 'home_topics_section_heading' ) ); ?></h2>
		</div>
	</div>
	<?php $shola_topics_lang = \SholaCore\Language::current(); ?>
	<ul class="topic-list">
		<?php foreach ( shola_get_topic_slugs_ordered() as $slug ) : ?>
			<?php
			$term = get_term_by( 'slug', $slug, 'topic' );
			if ( ! $term ) {
				continue;
			}
			$term_link  = shola_build_term_link_for_lang( $term, $shola_topics_lang );
			$term_label = shola_get_term_label( $term, $shola_topics_lang );
			// Per-language on both sides — $term->count mixes languages together.
			$term_count = shola_get_term_post_count( $term, $shola_topics_lang );
			?>
			<li><a href="<?php echo esc_url( $term_link ? $term_link : get_term_link( $term ) ); ?>">
				<span class="name"><?php echo esc_html( $term_label ); ?></span>
				<?php if ( 'en' === $shola_topics_lang ) : ?>
					<?php /* translators: %s: number of articles. */ ?>
					<span class="count"><?php echo esc_html( sprintf( _n( '%s article', '%s articles', $term_count, 'shola-jawid' ), number_format_i18n( $term_count ) ) ); ?></span></a></li>
				<?php else : ?>
					<?php /* translators: %s: number of articles. */ ?>
					<span class="count"><?php echo esc_html( sprintf( _n( '%s مقاله', '%s مقاله', $term_count, 'shola-jawid' ), shola_to_persian_digits( $term_count ) ) ); ?></span></a></li>
				<?php endif; ?>
		<?php endforeach; ?>
	</ul>
</section>

<?php
/*
 * اطلاعیه‌ها had no full section of its own here from Phase B (2026-08-24,
 * client-approved, see docs/CHANGELOG.md) until Phase 11 (2026-09-07),
 * when it returned in a different form — a spotlight tile inside تازه‌ترین
 * مقالات's own grid, not a standalone section — see this file's top
 * docblock and template-parts/cards/announcement-spotlight.php. Left
 * this historical note in place rather than deleting it outright, since
 * it still correctly describes why there's no *dedicated* اطلاعیه‌ها
 * section at this position in the page.
 *
 * A second, unused `$documents_query` used to sit here too (dead code —
 * nothing below it ever rendered from it, confirmed by reading the rest
 * of the file). Removed 2026-09-05 (Phase 4, Technical Scoping Plan)
 * while reworking this page's document queries elsewhere, rather than
 * left in place as leftover clutter.
 */
?>
<?php get_footer(); ?>

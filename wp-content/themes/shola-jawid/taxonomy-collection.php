<?php
/**
 * Template: taxonomy-collection.php — document archive for the
 * `collection` taxonomy (one template for all 4 terms). Converted from
 * 03_UI_Design/shola-jawid-ui/pages/body-library-classics.html (and its
 * 3 structurally identical siblings) — Phase 4.2.
 *
 * Cover-thumbnail grid added 2026-09-25, per Farhad relaying the
 * client's explicit ask against a live screenshot: the plain text-row
 * list (document-row.php — title + a small download button, no cover)
 * "does not have their thumbnail of the cover page" and "should not
 * look like a list." Switched to the exact `.issue-grid` +
 * issue-card.php pairing already used for the same "paginated grid of
 * PDF covers" job on page-party-publications.php — issue-card.php was
 * already generalized to work with the `document` post type (its own
 * docblock says so), so no new card template was needed. `posts_per_page`
 * raised 6 -> 20 to match the client's "paginate past ~20" ask.
 *
 * Column count: briefly given its own `.issue-grid--library` 3-column
 * override the same day, then reverted a round later per Farhad's
 * follow-up design-head assessment against a live screenshot — 3
 * columns made each cover far too large for comfortable archive
 * browsing at desktop width. Plain `.issue-grid` (no modifier) is used
 * instead, matching انتشارات حزب/اسناد حزب's own paginated grids and the
 * homepage teasers exactly: 3 columns on mobile, fluid auto-fit on
 * tablet, a flat 6-column row on desktop.
 *
 * `.article-crumb` breadcrumb added 2026-09-25, per Farhad relaying the
 * client's explicit ask for one "on all levels that require it" across
 * کتابخانه — this page had none. Three levels (Home / کتابخانه /
 * {collection}), the same pattern taxonomy-party_document_category.php
 * and single-document.php's own (already-correct) breadcrumb both use.
 *
 * @package shola-jawid
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$term       = get_queried_object();
$shola_lang = \SholaCore\Language::current();

/*
 * A term hidden from this page's language (english-version/10-category-
 * term-visibility/00-plan.md "نمایش در" field) redirects to that
 * language's homepage instead of rendering -- same non-404 pattern
 * already used for other hidden-content cases. Checked before
 * get_header() so no output has started yet.
 */
if ( class_exists( '\SholaCore\Category_Manager' ) && ! \SholaCore\Category_Manager::term_matches_language( $term, $shola_lang ) ) {
	wp_safe_redirect( home_url( 'en' === $shola_lang ? '/en/' : '/' ), 301 );
	exit;
}

get_header();

$paged = max( 1, get_query_var( 'paged' ) );

// Language-aware term name/link, not the raw Persian-only values.
$term_label = shola_get_term_label( $term, $shola_lang );
$term_link  = shola_build_term_link_for_lang( $term, $shola_lang );
$term_link  = $term_link ? $term_link : get_term_link( $term );

$collections = shola_get_library_collections();

$archive_query = new WP_Query(
	\SholaCore\Language::add_language_filter(
		array(
			'post_type'      => 'document',
			'posts_per_page' => 20,
			'paged'          => $paged,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => 'collection',
					'field'    => 'term_id',
					'terms'    => $term->term_id,
				),
			),
		)
	)
);
?>
	<section class="wrap section-top">

		<nav class="article-crumb mt-lg" aria-label="<?php esc_attr_e( 'مسیر', 'shola-jawid' ); ?>">
			<a href="<?php echo esc_url( ( 'en' === $shola_lang ) ? home_url( '/en/' ) : home_url( '/' ) ); ?>"><?php esc_html_e( 'صفحهٔ اصلی', 'shola-jawid' ); ?></a>
			<span aria-hidden="true"> / </span>
			<a href="<?php echo esc_url( ( 'en' === $shola_lang ) ? home_url( '/en/library/' ) : home_url( '/library/' ) ); ?>"><?php esc_html_e( 'کتابخانه', 'shola-jawid' ); ?></a>
			<span aria-hidden="true"> / </span>
			<a class="active" href="<?php echo esc_url( $term_link ); ?>"><?php echo esc_html( $term_label ); ?></a>
		</nav>

		<header class="page-header page-header--narrow page-header--tight">
			<div class="kicker-row">
				<p class="section-marker"></p>
				<h1 class="h-page"><?php echo esc_html( $term_label ); ?></h1>
			</div>
			<?php if ( shola_get_term_description( $term ) ) : ?>
				<p class="dek"><?php echo esc_html( shola_get_term_description( $term ) ); ?></p>
			<?php endif; ?>
		</header>

		<nav class="topic-nav" aria-label="<?php esc_attr_e( 'پیمایش مجموعه‌ها', 'shola-jawid' ); ?>">
			<?php foreach ( $collections as $nav_term ) : ?>
				<?php
				$nav_term_link = shola_build_term_link_for_lang( $nav_term, $shola_lang );
				$nav_term_link = $nav_term_link ? $nav_term_link : get_term_link( $nav_term );
				?>
				<a<?php echo ( $nav_term->term_id === $term->term_id ) ? ' class="active"' : ''; ?> href="<?php echo esc_url( $nav_term_link ); ?>"><?php echo esc_html( shola_get_term_label( $nav_term, $shola_lang ) ); ?></a>
			<?php endforeach; ?>
		</nav>

		<?php if ( $archive_query->have_posts() ) : ?>
			<div class="issue-grid">
				<?php
				while ( $archive_query->have_posts() ) :
					$archive_query->the_post();
					get_template_part( 'template-parts/cards/issue-card', null, array( 'post' => get_post() ) );
				endwhile;
				wp_reset_postdata();
				?>
			</div>

			<?php if ( $archive_query->max_num_pages > 1 ) : ?>
				<div class="pagination" aria-label="<?php esc_attr_e( 'صفحه‌بندی', 'shola-jawid' ); ?>">
					<?php
					$links = paginate_links(
						array(
							'total'     => $archive_query->max_num_pages,
							'current'   => $paged,
							'type'      => 'array',
							'prev_text' => shola_pagination_prev_text(),
							'next_text' => shola_pagination_next_text(),
						)
					);
					if ( $links ) {
						foreach ( $links as $link ) {
							$link = shola_persian_digits_pagination_link( $link );
							$link = str_replace( 'page-numbers', 'page-num', $link );
							echo wp_kses_post( $link );
						}
					}
					?>
				</div>
			<?php endif; ?>
		<?php else : ?>
			<p class="dek"><?php esc_html_e( 'هنوز مطلبی در این بخش منتشر نشده است.', 'shola-jawid' ); ?></p>
		<?php endif; ?>

	</section>
<?php
get_footer();

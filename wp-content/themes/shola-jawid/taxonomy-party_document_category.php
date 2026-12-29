<?php
/**
 * Template: taxonomy-party_document_category.php — اسناد حزب archive for
 * the `party_document_category` taxonomy (one template for every term).
 * Added 2026-09-24, per the client's explicit request to bring اسناد حزب
 * to parity with کتابخانه's own per-collection archive
 * (taxonomy-collection.php), which this file deliberately mirrors the
 * structure of — same header/nav/pagination shape — while swapping in
 * اسناد حزب's own existing `.issue-grid`/`issue-card` display (the pattern
 * page-party-documents.php already uses), not کتابخانه's
 * document-row list.
 *
 * The cross-subsection nav strip is built from
 * shola_get_party_document_subsections() (inc/template-tags.php) — a live
 * get_terms() call, not a hardcoded slug array like
 * taxonomy-collection.php's own `$collection_slugs` (found, during this
 * feature's planning, to require a code change for any new `collection`
 * term to ever appear). Any term created, renamed, or deleted for
 * `party_document_category` from wp-admin is reflected here immediately,
 * with no such gap. That helper excludes this taxonomy's «دسته‌بندی‌نشده»
 * fallback term outright (Category_Manager, `NO_UNCATEGORIZED_FALLBACK`)
 * per a 2026-09-24 client correction — see its own docblock.
 *
 * `.article-crumb` breadcrumb added 2026-09-25, per Farhad relaying the
 * client's explicit ask for one here "like the rest of the site" —
 * three-level Home / اسناد حزب / {term}, the same pattern
 * taxonomy-publication.php's own leaf view already uses for Home / نشرات
 * / {parent} / {دوره}.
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

$subsections = shola_get_party_document_subsections();

$archive_query = new WP_Query(
	\SholaCore\Language::add_language_filter(
		array(
			'post_type'      => 'party_document',
			'posts_per_page' => 20,
			'paged'          => $paged,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => 'party_document_category',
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
			<a href="<?php echo esc_url( ( 'en' === $shola_lang ) ? home_url( '/en/party-documents/' ) : home_url( '/party-documents/' ) ); ?>"><?php esc_html_e( 'اسناد حزب', 'shola-jawid' ); ?></a>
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

		<nav class="topic-nav" aria-label="<?php esc_attr_e( 'پیمایش دسته‌های اسناد حزب', 'shola-jawid' ); ?>">
			<?php foreach ( $subsections as $subsection ) : ?>
				<a<?php echo ( $subsection['term']->term_id === $term->term_id ) ? ' class="active"' : ''; ?> href="<?php echo esc_url( $subsection['link'] ); ?>"><?php echo esc_html( $subsection['name'] ); ?></a>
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
			<p class="dek"><?php esc_html_e( 'هنوز سندی در این دسته منتشر نشده است.', 'shola-jawid' ); ?></p>
		<?php endif; ?>

	</section>
<?php
get_footer();

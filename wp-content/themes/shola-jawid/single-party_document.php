<?php
/**
 * Template: single-party_document.php — single اسناد حزب item view (PDF
 * preview + download). Applies to the `party_document` CPT
 * (shola-core\Post_Types), added 2026-09-04 per Farhad relaying a client
 * correction: اسناد حزب is its own independent section, not a shelf
 * inside کتابخانه (see that class's docblock for the full history).
 *
 * Modeled directly on single-party_publication.php (same PDF-download-
 * with-cover anatomy), with two additions that content type doesn't have:
 * a «شمارهٔ سریال» row (shcore_serial_number) and a «دسته» row (the
 * optional, self-managed party_document_category taxonomy — shown only
 * when at least one category has actually been assigned, since the
 * client asked for this to be optional, not a required classification).
 *
 * Breadcrumb extended 2026-09-25 to a third, conditional level (the
 * document's own subsection) per Farhad relaying the client's explicit
 * correction against a live screenshot: it previously stopped at اسناد
 * حزب, the same two levels the site's own URL for this document did
 * before this same round's permalink-structure change
 * (Post_Types::filter_party_document_permalink()) added the subsection
 * segment there too. Mirrors single.php's own conditional third crumb
 * for `topic` exactly (omitted entirely for a document with no category
 * — an ordinary state, see Category_Manager::NO_UNCATEGORIZED_FALLBACK
 * — rather than showing an empty or placeholder crumb).
 *
 * `.single-party-document` wrapper class added 2026-09-25, per Farhad
 * relaying the client's ask (design-head framing, against a live
 * screenshot) to make this page noticeably more compact — smaller
 * cover, smaller title, tighter meta spacing, a smaller "سایر اسناد
 * حزب" heading — so a visitor sees the page without scrolling as much.
 * `.issue-hero`/`.article-title--doc`/`.h-section` are shared with
 * single-issue.php/single-document.php/single-party_publication.php, so
 * this compacting is scoped to `.single-party-document` specifically
 * (main.css) rather than changing those shared base rules, which would
 * have also shrunk نشریه/کتابخانه/انتشارات حزب's own single-item pages —
 * not asked for.
 *
 * @package shola-jawid
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();

	$pdf_id   = (int) get_post_meta( get_the_ID(), 'shcore_pdf_id', true );
	$pdf_url  = $pdf_id ? wp_get_attachment_url( $pdf_id ) : '';
	$pdf_size = shola_get_pdf_size( $pdf_id );

	$serial_number = get_post_meta( get_the_ID(), 'shcore_serial_number', true );
	// Optional (2026-09-19) — see class-meta-fields.php's shcore_subtitle
	// docblock: long titles split into title + subtitle so the large
	// .article-title font-size doesn't have to carry the whole string.
	$subtitle   = get_post_meta( get_the_ID(), 'shcore_subtitle', true );
	$categories = get_the_terms( get_the_ID(), 'party_document_category' );
	$categories = ( $categories && ! is_wp_error( $categories ) ) ? $categories : array();

	$shola_pd_lang = \SholaCore\Language::current();

	$related_query = new WP_Query(
		\SholaCore\Language::add_language_filter(
			array(
				'post_type'      => 'party_document',
				'posts_per_page' => 3,
				'post__not_in'   => array( get_the_ID() ),
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		)
	);

	if ( $categories ) {
		$shola_pd_cat_link = shola_build_term_link_for_lang( $categories[0], $shola_pd_lang );
		$shola_pd_cat_link = $shola_pd_cat_link ? $shola_pd_cat_link : get_term_link( $categories[0] );
	}
	?>

	<section class="wrap single-party-document">

		<nav class="article-crumb mt-lg" aria-label="<?php esc_attr_e( 'مسیر', 'shola-jawid' ); ?>">
			<a href="<?php echo esc_url( ( 'en' === $shola_pd_lang ) ? home_url( '/en/' ) : home_url( '/' ) ); ?>"><?php esc_html_e( 'صفحهٔ اصلی', 'shola-jawid' ); ?></a>
			<span aria-hidden="true"> / </span>
			<?php if ( $categories ) : ?>
				<a href="<?php echo esc_url( ( 'en' === $shola_pd_lang ) ? home_url( '/en/party-documents/' ) : home_url( '/party-documents/' ) ); ?>"><?php esc_html_e( 'اسناد حزب', 'shola-jawid' ); ?></a>
				<span aria-hidden="true"> / </span>
				<a class="active" href="<?php echo esc_url( $shola_pd_cat_link ); ?>"><?php echo esc_html( shola_get_term_label( $categories[0], $shola_pd_lang ) ); ?></a>
			<?php else : ?>
				<a class="active" href="<?php echo esc_url( ( 'en' === $shola_pd_lang ) ? home_url( '/en/party-documents/' ) : home_url( '/party-documents/' ) ); ?>"><?php esc_html_e( 'اسناد حزب', 'shola-jawid' ); ?></a>
			<?php endif; ?>
		</nav>

		<div class="issue-hero">

			<a
				<?php
				if ( $pdf_url ) :
					?>
					href="<?php echo esc_url( $pdf_url ); ?>" download
					<?php
else :
	?>
					href="#"<?php endif; ?>
				class="issue-cover"
				aria-label="<?php esc_attr_e( 'دریافت PDF', 'shola-jawid' ); ?>"
			>
				<?php echo shola_get_featured_image( get_post(), 'shola_issue_cover', array( 'loading' => 'eager' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- shola_get_featured_image() escapes internally. ?>
			</a>

			<div>
				<p class="badge-current"><?php esc_html_e( 'اسناد حزب', 'shola-jawid' ); ?></p>
				<h1 class="article-title article-title--doc mt-sm"><?php the_title(); ?></h1>
				<?php if ( $subtitle ) : ?>
					<p class="article-subtitle"><?php echo esc_html( $subtitle ); ?></p>
				<?php endif; ?>
				<?php if ( has_excerpt() ) : ?>
					<p class="article-dek mt-sm"><?php echo esc_html( shola_trim_excerpt( null, 34 ) ); ?></p>
				<?php endif; ?>

				<dl class="issue-meta">
					<dt><?php esc_html_e( 'تاریخ نشر', 'shola-jawid' ); ?></dt>
					<dd><time datetime="<?php echo esc_attr( shola_get_iso_datetime() ); ?>"><?php echo esc_html( get_the_date( '', get_the_ID() ) ); ?></time></dd>

					<?php if ( $serial_number ) : ?>
						<dt><?php esc_html_e( 'شمارهٔ سریال', 'shola-jawid' ); ?></dt>
						<dd><?php echo esc_html( $serial_number ); ?></dd>
					<?php endif; ?>

					<?php if ( $categories ) : ?>
						<dt><?php esc_html_e( 'دسته', 'shola-jawid' ); ?></dt>
						<dd>
							<?php
							echo esc_html(
								implode(
									'en' === $shola_pd_lang ? ', ' : '، ',
									array_map(
										function ( $category ) use ( $shola_pd_lang ) {
											return shola_get_term_label( $category, $shola_pd_lang );
										},
										$categories
									)
								)
							);
							?>
						</dd>
					<?php endif; ?>

					<?php if ( $pdf_size ) : ?>
						<dt><?php esc_html_e( 'حجم فایل', 'shola-jawid' ); ?></dt>
						<dd lang="en"><?php echo esc_html( $pdf_size ); ?> · PDF</dd>
					<?php endif; ?>
				</dl>

				<div class="row mt-sm">
					<?php if ( $pdf_url ) : ?>
						<a class="btn btn-primary" href="<?php echo esc_url( $pdf_url ); ?>" download><?php esc_html_e( 'دریافت PDF', 'shola-jawid' ); ?></a>
						<a class="btn btn-ghost" href="<?php echo esc_url( $pdf_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'پیش‌نمایش درون‌مرورگری', 'shola-jawid' ); ?></a>
					<?php else : ?>
						<a class="btn btn-primary" href="#"><?php esc_html_e( 'دریافت PDF', 'shola-jawid' ); ?></a>
						<a class="btn btn-ghost" href="#"><?php esc_html_e( 'پیش‌نمایش درون‌مرورگری', 'shola-jawid' ); ?></a>
					<?php endif; ?>
				</div>
			</div>

		</div>

		<?php if ( get_the_content() ) : ?>
			<div class="wrap-read doc-about">
				<div class="kicker-row">
					<p class="section-marker"></p>
					<h2 class="h-section"><?php esc_html_e( 'جزئیات سند', 'shola-jawid' ); ?></h2>
				</div>
				<div class="prose">
					<?php the_content(); ?>
				</div>
			</div>
		<?php endif; ?>

		<?php if ( $related_query->have_posts() ) : ?>
			<div class="kicker-row">
				<p class="section-marker"></p>
				<h2 class="h-section doc-related-head"><?php esc_html_e( 'سایر اسناد حزب', 'shola-jawid' ); ?></h2>
			</div>
			<div class="issue-grid">
				<?php
				while ( $related_query->have_posts() ) :
					$related_query->the_post();
					get_template_part( 'template-parts/cards/issue-card', null, array( 'post' => get_post() ) );
				endwhile;
				wp_reset_postdata();
				?>
			</div>
		<?php endif; ?>

	</section>
	<?php
endwhile;

get_footer();

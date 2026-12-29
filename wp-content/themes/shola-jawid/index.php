<?php
// Template: index.php — required WP-core fallback template (theme is
// "broken" without it, independent of the template hierarchy). Real
// front-page/single/archive templates land per-page through the rest of
// Phase 4; this stays a fallback for ordinary pages, and lists tag and
// other archives with the same rows as the search results.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
	<div class="wrap sect">
		<?php
		if ( is_archive() ) :
			?>
			<header class="page-header page-header--narrow">
				<h1 class="h-page"><?php echo esc_html( get_queried_object() instanceof WP_Term ? shola_get_term_label( get_queried_object(), class_exists( '\SholaCore\Language' ) ? \SholaCore\Language::current() : 'fa' ) : post_type_archive_title( '', false ) ); ?></h1>
			</header>
			<div class="search-results-wrap">
				<ul class="stack-lg">
					<?php
					while ( have_posts() ) :
						the_post();
						get_template_part( 'template-parts/search/result' );
					endwhile;
					?>
				</ul>
				<?php
				$shola_page_links = paginate_links(
					array(
						'type'      => 'array',
						'prev_text' => shola_pagination_prev_text(),
						'next_text' => shola_pagination_next_text(),
					)
				);
				if ( $shola_page_links ) :
					?>
					<div class="pagination">
						<?php
						foreach ( $shola_page_links as $shola_page_link ) {
							echo wp_kses_post( str_replace( 'page-numbers', 'page-num', shola_persian_digits_pagination_link( $shola_page_link ) ) );
						}
						?>
					</div>
				<?php endif; ?>
			</div>
			<?php
		elseif ( have_posts() ) :
			while ( have_posts() ) :
				the_post();
				the_title( '<h1 class="h-page">', '</h1>' );
				the_content();
			endwhile;
		endif;
		?>
	</div>
<?php
get_footer();

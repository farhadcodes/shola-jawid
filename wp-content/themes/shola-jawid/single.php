<?php
/**
 * Template: single.php — single article/note view.
 * Converted from 03_UI_Design/shola-jawid-ui/pages/body-article-single.html
 * (Phase 4.2). Applies to the native `post` type (articles/notes) — issue
 * and document have their own single-issue.php/single-document.php.
 *
 * Also reused for `editors_pick` (گزیده‌ها), 2026-10-01, per Farhad's
 * explicit instruction: "the same as the articles but independent," so
 * the existing article single view is the right template rather than a
 * new single-editors_pick.php. WordPress's own template hierarchy falls
 * back to this file automatically for that post type (no
 * single-editors_pick.php exists) — no routing change was needed here,
 * only the breadcrumb below, since `editors_pick` posts carry no `topic`
 * terms and the fixed موضوعات crumb link below was always unconditional.
 *
 * @package shola-jawid
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();

	$terms      = get_the_terms( get_the_ID(), 'topic' );
	$terms      = ( $terms && ! is_wp_error( $terms ) ) ? $terms : array();
	$topic      = shola_get_primary_topic( get_the_ID() );
	$is_tarjome = (bool) get_post_meta( get_the_ID(), 'shcore_is_selected', true );
	// Optional (2026-10-01, spec-audit gap B4) — see class-meta-fields.php's
	// shcore_subtitle docblock: long titles split into title + subtitle,
	// same .article-subtitle class already used by the PDF single templates.
	$subtitle          = get_post_meta( get_the_ID(), 'shcore_subtitle', true );
	$stats             = shola_get_reading_stats();
	$post_tags         = get_the_tags();
	$post_tags         = ( $post_tags && ! is_wp_error( $post_tags ) ) ? $post_tags : array();
	$thumb_id          = get_post_thumbnail_id();
	$caption           = $thumb_id ? wp_get_attachment_caption( $thumb_id ) : '';
	$shola_single_lang = \SholaCore\Language::current();

	/*
	 * پربازدیدترین (Most Viewed) — added 2026-09-15, per Farhad: the
	 * article sidebar (.article-sidebar, below) is sticky on desktop but
	 * only ever holds word-count + tags, leaving a large empty column
	 * beneath them next to a long article — flagged live from a
	 * screenshot with the empty area circled. Same ranking pool/query as
	 * front-page.php's homepage panel (articles + گزارش/reports, both
	 * post type `post`, plus اطلاعیه/announcements; publications excluded
	 * — see front-page.php's own comment for the full reasoning), with
	 * the current article itself excluded so it can't recommend itself.
	 * Rendered twice below (not queried twice) — once inside
	 * .article-sidebar for the desktop sticky column, once as its own
	 * section after the article ends for mobile/tablet — see the CSS
	 * comment on .article-most-viewed for why two DOM copies, toggled by
	 * display:none per breakpoint, was the right call here instead of a
	 * single reordered element.
	 */
	$most_viewed_query = new WP_Query(
		\SholaCore\Language::add_language_filter(
			array(
				'post_type'           => array( 'post', 'announcement' ),
				'posts_per_page'      => 5,
				'post__not_in'        => array( get_the_ID() ),
				'orderby'             => 'meta_value_num',
				'meta_key'            => 'shcore_view_count', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- same established pattern as taxonomy-topic.php's پرخواننده‌ترین tab; dataset is small.
				'order'               => 'DESC',
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			)
		)
	);
	$has_mostviewed    = $most_viewed_query->have_posts();
	?>

	<div class="progress-track" aria-hidden="true"><div class="progress-bar"></div></div>

	<article data-progress-scope>

		<div class="article-hero">
			<div class="article-hero-visual">
				<div class="article-hero-media">
					<?php echo shola_get_featured_image( get_post(), 'shola_article_hero', array( 'loading' => 'eager' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- shola_get_featured_image() escapes internally. ?>
				</div>

				<header class="wrap article-header">
					<?php
					$shola_topic_link = $topic ? shola_build_term_link_for_lang( $topic, $shola_single_lang ) : '';
					$shola_topic_link = $shola_topic_link ? $shola_topic_link : ( $topic ? get_term_link( $topic ) : '' );
					$shola_en         = ( 'en' === $shola_single_lang );
					?>
					<nav class="article-crumb" aria-label="<?php esc_attr_e( 'مسیر', 'shola-jawid' ); ?>">
						<a href="<?php echo esc_url( $shola_en ? home_url( '/en/' ) : home_url( '/' ) ); ?>"><?php esc_html_e( 'صفحهٔ اصلی', 'shola-jawid' ); ?></a>
						<?php if ( 'editors_pick' === get_post_type() ) : ?>
							<span aria-hidden="true"> / </span>
							<a class="active" href="<?php echo esc_url( $shola_en ? home_url( '/en/editors-picks/' ) : home_url( '/editors-picks/' ) ); ?>"><?php esc_html_e( 'گزیده‌ها', 'shola-jawid' ); ?></a>
						<?php elseif ( 'leaflet' === get_post_type() ) : ?>
							<span aria-hidden="true"> / </span>
							<a class="active" href="<?php echo esc_url( $shola_en ? home_url( '/en/leaflets/' ) : home_url( '/leaflets/' ) ); ?>"><?php esc_html_e( 'تراکت‌ها', 'shola-jawid' ); ?></a>
						<?php else : ?>
							<span aria-hidden="true"> / </span>
							<a href="<?php echo esc_url( $shola_en ? home_url( '/en/topics/' ) : home_url( '/topics/' ) ); ?>"><?php echo esc_html( shola_get_label( 'breadcrumb_topics_label' ) ); ?></a>
							<?php if ( $is_tarjome ) : ?>
								<span aria-hidden="true"> / </span>
								<a class="<?php echo $topic ? '' : 'active'; ?>" href="<?php echo esc_url( $shola_en ? home_url( '/en/selected/' ) : home_url( '/selected/' ) ); ?>"><?php esc_html_e( 'ترجمه', 'shola-jawid' ); ?></a>
							<?php endif; ?>
							<?php if ( $topic ) : ?>
								<span aria-hidden="true"> / </span>
								<a class="active" href="<?php echo esc_url( $shola_topic_link ); ?>"><?php echo esc_html( shola_get_term_label( $topic, $shola_single_lang ) ); ?></a>
							<?php endif; ?>
						<?php endif; ?>
					</nav>

					<h1 class="article-title"><?php the_title(); ?></h1>
					<?php if ( $subtitle ) : ?>
						<p class="article-subtitle"><?php echo esc_html( $subtitle ); ?></p>
					<?php endif; ?>
					<?php if ( has_excerpt() ) : ?>
						<p class="article-dek"><?php echo esc_html( shola_trim_excerpt( null, 34 ) ); ?></p>
					<?php endif; ?>
				</header>
			</div>

			<?php if ( $caption ) : ?>
				<p class="article-hero-caption"><?php echo esc_html( $caption ); ?></p>
			<?php endif; ?>
		</div>

		<div class="wrap article-body">

			<aside class="article-sidebar" aria-label="<?php esc_attr_e( 'اطلاعات مقاله', 'shola-jawid' ); ?>">
				<?php
				/*
				 * نویسنده (byline) and سردبیر مسئول (managing editor)
				 * removed site-wide, 2026-09-02, per the client's explicit
				 * instruction (relayed by Farhad): no author/username of
				 * any kind should be publicly displayed. Dates and every
				 * other label stay. shcore_byline/shcore_author_note post
				 * meta and shola_get_managing_editor() (inc/template-
				 * tags.php) are unused here now but deliberately left
				 * in place — not a data-model change, just no longer
				 * rendered, in case this is ever reversed.
				 */
				?>
				<?php
				/*
				 * Redesigned 2026-09-16, per Farhad flagging a live
				 * screenshot: the old single "۱۱۵۸ واژه · ۵ دقیقه خواندن"
				 * line crammed word count and reading time together with
				 * no publication date anywhere in the sidebar at all. Now
				 * three separate, icon-labeled rows — date (with weekday,
				 * `get_the_date('l j F Y')` — the same "l j F Y" format
				 * shola_get_masthead_runner() uses for today's date,
				 * applied here to the post's own date instead), word
				 * count, and reading time — each clearly on its own line.
				 * `.article-meta-box`'s border-block treatment (main.css)
				 * deliberately reuses the same quiet, no-fill, top/bottom-
				 * rule pattern .issue-meta already established elsewhere
				 * on the site for boxed metadata, rather than inventing a
				 * new filled/bordered box style.
				 */
				?>
				<div class="article-meta-box">
					<p class="article-meta-row">
						<?php echo shola_date_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static, trusted inline SVG, not user input. ?>
						<span><?php echo esc_html( get_the_date( 'l j F Y' ) ); ?></span>
					</p>
					<p class="article-meta-row">
						<?php echo shola_word_count_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static, trusted inline SVG, not user input. ?>
						<span><?php echo esc_html( sprintf( /* translators: %s: word count. */ __( '%s واژه', 'shola-jawid' ), shola_to_persian_digits( $stats['words'] ) ) ); ?></span>
					</p>
					<p class="article-meta-row">
						<?php echo shola_clock_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static, trusted inline SVG, not user input. ?>
						<span><?php echo esc_html( sprintf( /* translators: %s: reading time in minutes. */ __( '%s دقیقه خواندن', 'shola-jawid' ), shola_to_persian_digits( $stats['minutes'] ) ) ); ?></span>
					</p>
				</div>
				<?php if ( $terms ) : ?>
					<ul class="tag-list">
						<?php foreach ( $terms as $term ) : ?>
							<?php
							$shola_tag_link = shola_build_term_link_for_lang( $term, $shola_single_lang );
							$shola_tag_link = $shola_tag_link ? $shola_tag_link : get_term_link( $term );
							?>
							<li><a class="tag-outline" href="<?php echo esc_url( $shola_tag_link ); ?>"><?php echo esc_html( shola_get_term_label( $term, $shola_single_lang ) ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>

				<?php if ( $has_mostviewed ) : ?>
					<div class="article-most-viewed article-most-viewed--desktop">
						<?php get_template_part( 'template-parts/cards/most-viewed-panel', null, array( 'posts' => $most_viewed_query->posts ) ); ?>
					</div>
				<?php endif; ?>
			</aside>

			<div class="prose">
				<?php the_content(); ?>
			</div>

		</div>

		<div class="wrap">
			<div class="article-footer">
				<?php if ( $post_tags ) : ?>
					<div>
						<?php // Bug fix, 2026-09-10: hardcoded English label, caught live by Farhad. ?>
						<p class="meta-mono"><?php esc_html_e( 'برچسب‌ها', 'shola-jawid' ); ?></p>
						<ul class="tag-list">
							<?php foreach ( $post_tags as $post_tag ) : ?>
								<li><a class="tag-outline" href="<?php echo esc_url( get_term_link( $post_tag ) ); ?>"><?php echo esc_html( $post_tag->name ); ?></a></li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>

				<div class="row">
					<?php
					$share_id    = 'share-menu-' . get_the_ID();
					$share_url   = get_permalink();
					$share_title = get_the_title();
					$share_links = array(
						'facebook' => array(
							'label' => __( 'فیس‌بوک', 'shola-jawid' ),
							'href'  => 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $share_url ),
							'icon'  => '<path d="M22 12a10 10 0 1 0-11.5 9.95v-7.04H7.9V12h2.6V9.8c0-2.6 1.55-4 3.9-4 1.1 0 2.3.2 2.3.2v2.5h-1.3c-1.3 0-1.7.8-1.7 1.6V12h2.9l-.5 2.9h-2.4v7.04A10 10 0 0 0 22 12Z"/>',
						),
						'telegram' => array(
							'label' => __( 'تلگرام', 'shola-jawid' ),
							'href'  => 'https://t.me/share/url?url=' . rawurlencode( $share_url ) . '&text=' . rawurlencode( $share_title ),
							'icon'  => '<path d="M21.9 4.6 18.8 19c-.2 1-.8 1.2-1.7.8l-4.6-3.4-2.2 2.1c-.3.3-.5.5-.9.5l.3-4.6L18 6.9c.4-.3-.1-.5-.5-.2L7 13.2l-4.4-1.4c-1-.3-1-1 .2-1.4L20.6 3.2c.8-.3 1.5.2 1.3 1.4Z"/>',
						),
						'whatsapp' => array(
							'label' => __( 'واتساپ', 'shola-jawid' ),
							'href'  => 'https://api.whatsapp.com/send?text=' . rawurlencode( $share_title . ' ' . $share_url ),
							'icon'  => '<path d="M12 2a10 10 0 0 0-8.5 15.2L2 22l4.9-1.3A10 10 0 1 0 12 2Zm5.8 14.2c-.2.6-1.3 1.2-1.8 1.3-.5.1-1 .1-1.7-.1-.4-.1-.9-.3-1.6-.6-2.8-1.2-4.6-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.9s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 1.9c.1.2.1.3 0 .5l-.3.5-.4.4c-.1.1-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1 2.1 1.4 2.4 1.5.3.1.4.1.6-.1l.7-.8c.2-.3.4-.2.7-.1l1.7.8c.2.1.4.2.5.3.1.2.1.9-.1 1.5Z"/>',
						),
						'x'        => array(
							'label' => __( 'ایکس', 'shola-jawid' ),
							'href'  => 'https://twitter.com/intent/tweet?url=' . rawurlencode( $share_url ) . '&text=' . rawurlencode( $share_title ),
							'icon'  => '<path d="M17.8 3h3l-6.7 7.7L22 21h-6.2l-4.8-6.3L5.4 21h-3l7.2-8.2L2 3h6.3l4.4 5.8L17.8 3Zm-1.1 16.2h1.7L7.3 4.7H5.5l11.2 14.5Z"/>',
						),
					);
					?>
					<div class="share-menu">
						<button type="button" class="link-more share-trigger" aria-haspopup="true" aria-expanded="false" aria-controls="<?php echo esc_attr( $share_id ); ?>">
							<?php esc_html_e( 'اشتراک', 'shola-jawid' ); ?> <span class="arr">↗</span>
						</button>
						<div class="share-dropdown" id="<?php echo esc_attr( $share_id ); ?>">
							<?php foreach ( $share_links as $key => $link ) : ?>
								<a
									class="share-option"
									href="<?php echo esc_url( $link['href'] ); ?>"
									target="_blank"
									rel="noopener"
									aria-label="<?php echo esc_attr( sprintf( /* translators: %s: platform name (Facebook, Telegram, etc.). */ __( 'اشتراک‌گذاری در %s', 'shola-jawid' ), $link['label'] ) ); ?>"
								>
									<svg class="glyph" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><?php echo $link['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static, trusted inline SVG defined above, not user input. ?></svg>
									<span><?php echo esc_html( $link['label'] ); ?></span>
								</a>
							<?php endforeach; ?>
							<button type="button" class="share-option share-copy" data-url="<?php echo esc_url( $share_url ); ?>" data-copied-label="<?php esc_attr_e( 'لینک کپی شد', 'shola-jawid' ); ?>">
								<svg class="glyph" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.9 3.5a5 5 0 0 1 7.07 7.07l-2.5 2.5a5 5 0 0 1-7.07 0 1 1 0 1 1 1.41-1.41 3 3 0 0 0 4.25 0l2.5-2.5a3 3 0 0 0-4.25-4.25l-1.2 1.2a1 1 0 1 1-1.41-1.42l1.2-1.19Zm-1.8 17a5 5 0 0 1-7.07-7.07l2.5-2.5a5 5 0 0 1 7.07 0 1 1 0 1 1-1.41 1.41 3 3 0 0 0-4.25 0l-2.5 2.5a3 3 0 0 0 4.25 4.25l1.2-1.2a1 1 0 1 1 1.41 1.42l-1.2 1.19Z"/></svg>
								<span class="share-copy-label"><?php esc_html_e( 'کپی لینک', 'shola-jawid' ); ?></span>
							</button>
						</div>
					</div>
				</div>
			</div>
		</div>

		<?php if ( $has_mostviewed ) : ?>
			<div class="wrap">
				<div class="article-most-viewed article-most-viewed--mobile">
					<?php get_template_part( 'template-parts/cards/most-viewed-panel', null, array( 'posts' => $most_viewed_query->posts ) ); ?>
				</div>
			</div>
		<?php endif; ?>

		<?php
		$related_query = false;
		if ( $topic ) {
			$related_query = new WP_Query(
				\SholaCore\Language::add_language_filter(
					array(
						'post_type'      => 'post',
						'posts_per_page' => 3,
						'post__not_in'   => array( get_the_ID() ),
						'orderby'        => 'date',
						'order'          => 'DESC',
						'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- small, fixed-vocabulary taxonomy, not a scale concern.
							array(
								'taxonomy' => 'topic',
								'field'    => 'term_id',
								'terms'    => $topic->term_id,
							),
						),
					)
				)
			);
		}
		?>
		<?php if ( $related_query && $related_query->have_posts() ) : ?>
			<section class="wrap related-rail" aria-label="<?php esc_attr_e( 'مطالب دیگر', 'shola-jawid' ); ?>">

				<div class="section-head kicker-row">
					<p class="section-marker"></p>
					<h2 class="h-section"><?php esc_html_e( 'مطالب دیگر', 'shola-jawid' ); ?></h2>
				</div>

				<div class="grid-cards">
					<?php
					while ( $related_query->have_posts() ) :
						$related_query->the_post();
						get_template_part( 'template-parts/cards/card', null, array( 'post' => get_post() ) );
					endwhile;
					wp_reset_postdata();
					?>
				</div>

			</section>
		<?php endif; ?>

	</article>

	<?php
endwhile;

get_footer();

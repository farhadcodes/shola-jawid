<?php
// Template: footer.php — footer + </main> + <head> close.
// Converted from 03_UI_Design/shola-jawid-ui/pages/_footer.html + the
// closing half of _shell.html (Phase 4.1). See header.php's docblock for
// the faithful-port notes shared by both.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
</main>

<footer class="footer">
	<div class="wrap">
		<div class="footer-grid">

			<div>
				<?php
				/*
				 * Logo in the footer (2026-09-14, Farhad's explicit ask;
				 * enlarged and made clickable same day after his live look
				 * called the first pass too small): replaces the plain text
				 * site name with the same logo set at Appearance →
				 * Customize → Site Identity — the same
				 * `get_theme_mod( 'custom_logo' )` header.php's `logo`/
				 * `logo-light`/`logo-radial` masthead layouts read, so
				 * there's still exactly one place to manage it (satisfies
				 * Farhad's "changeable from the Customizer" ask — it
				 * already was, no new field needed). Independent of which
				 * masthead layout is active (including `default`, the
				 * plain text one) — the footer always prefers the logo
				 * once one is set. Falls back to the plain text nameplate
				 * (also linked home, for the same reason) if no logo has
				 * been uploaded yet, same fallback pattern as the header,
				 * so an empty Customizer field never leaves the footer
				 * looking broken.
				 * Wrapped in a home link — Farhad's explicit ask ("it
				 * should be clickable... redirecting to the home page"),
				 * which the first pass (a bare `<img>`) didn't have.
				 */
				$shola_footer_logo_id = get_theme_mod( 'custom_logo' );
				$shola_footer_lang    = \SholaCore\Language::current();
				$shola_footer_home    = ( 'en' === $shola_footer_lang ) ? home_url( '/en/' ) : home_url( '/' );
				?>
				<a href="<?php echo esc_url( $shola_footer_home ); ?>" class="footer-logo-link" aria-label="<?php echo esc_attr( get_bloginfo( 'name', 'display' ) . ' — ' . __( 'صفحهٔ اصلی', 'shola-jawid' ) ); ?>">
					<?php
					if ( $shola_footer_logo_id ) {
						echo wp_get_attachment_image(
							$shola_footer_logo_id,
							'full',
							false,
							array(
								'class'   => 'footer-logo',
								'loading' => 'lazy',
								'alt'     => get_bloginfo( 'name', 'display' ),
							)
						);
					} else {
						?>
						<span class="footer-name"><?php bloginfo( 'name' ); ?></span>
						<?php
					}
					?>
				</a>
				<p class="footer-tagline">
					<?php
					/*
					 * Editable via Appearance -> Customize -> Site Identity
					 * (inc/customizer.php, 2026-10-03, Farhad's ask) — no
					 * longer a hardcoded string, so changing the party
					 * description here doesn't require a code deploy.
					 */
					echo esc_html( shola_get_footer_tagline( $shola_footer_lang ) );
					?>
				</p>
				<ul class="footer-social" aria-label="<?php esc_attr_e( 'شبکه‌های اجتماعی', 'shola-jawid' ); ?>">
					<?php foreach ( shola_get_social_links() as $social ) : ?>
						<li><a href="<?php echo esc_url( $social['url'] ); ?>" aria-label="<?php echo esc_attr( $social['label'] ); ?>"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><?php echo $social['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static, trusted inline SVG defined in shola_get_social_links(), not user input. ?></svg></a></li>
					<?php endforeach; ?>
				</ul>
			</div>

			<nav class="footer-col" aria-label="<?php esc_attr_e( 'نشرات', 'shola-jawid' ); ?>">
				<h3><?php esc_html_e( 'نشرات', 'shola-jawid' ); ?></h3>
				<ul>
					<?php foreach ( shola_get_publication_slugs_ordered() as $slug ) : ?>
						<?php
						$term = get_term_by( 'slug', $slug, 'publication' );
						if ( ! $term ) {
							continue;
						}
						$term_link = shola_build_term_link_for_lang( $term, $shola_footer_lang );
						$term_link = $term_link ? $term_link : get_term_link( $term );
						?>
						<li><a href="<?php echo esc_url( $term_link ); ?>"><?php echo esc_html( shola_get_term_label( $term, $shola_footer_lang ) ); ?></a></li>
					<?php endforeach; ?>
					<li><a href="<?php echo esc_url( ( 'en' === $shola_footer_lang ) ? home_url( '/en/publications/' ) : home_url( '/publications/' ) ); ?>"><?php echo esc_html( ( 'en' === $shola_footer_lang ) ? 'All Issues' : __( 'همهٔ شماره‌ها', 'shola-jawid' ) ); ?></a></li>
				</ul>
			</nav>

			<nav class="footer-col" aria-label="<?php echo esc_attr( shola_get_label( 'nav_topics_label' ) ); ?>">
				<h3><?php echo esc_html( shola_get_label( 'nav_topics_label' ) ); ?></h3>
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'footer_topics',
						'container'      => false,
						'items_wrap'     => '<ul>%3$s</ul>',
						'fallback_cb'    => 'shola_fallback_footer_topics',
					)
				);
				?>
			</nav>

			<nav class="footer-col" aria-label="<?php esc_attr_e( 'پیوندهای سایت', 'shola-jawid' ); ?>">
				<h3><?php esc_html_e( 'سایت', 'shola-jawid' ); ?></h3>
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'footer_site',
						'container'      => false,
						'items_wrap'     => '<ul>%3$s</ul>',
						'fallback_cb'    => 'shola_fallback_footer_site',
					)
				);
				?>
			</nav>

		</div>

		<div class="footer-base">
			<?php
			/*
			 * Jalali year computed live via wp_date('Y') — not hardcoded —
			 * same wp_date()-for-Jalali-year pattern already used in
			 * inc/template-tags.php. Added 2026-10-01, spec-audit gap B1.
			 */
			?>
			<p><?php echo esc_html( sprintf( /* translators: 1: Jalali year, 2: site name. */ __( '© %1$s · %2$s · بازنشر با ذکر منبع آزاد است', 'shola-jawid' ), wp_date( 'Y' ), get_bloginfo( 'name', 'display' ) ) ); ?></p>
			<?php
			/*
			 * Search + language switcher, every breakpoint — added
			 * 2026-11-27, Farhad's explicit ask: the masthead's own
			 * switcher link disappears below 1400px with no equally
			 * prominent alternative, and the footer had no search entry
			 * point at all before this. shola_render_language_switch_link()
			 * already handles the admin's "hide the EN link" setting on
			 * its own, so this needs no extra check here.
			 */
			?>
			<div class="footer-utility">
				<?php
				shola_render_compact_search_form( 'footer-search', 'footer' );
				shola_render_language_switch_link( 'footer-lang-switch' );
				?>
			</div>
		</div>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>

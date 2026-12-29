<?php
// inc/setup.php — theme_support, nav menus, image sizes, admin footer credit.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register theme supports, nav menu locations, and image sizes.
 *
 * Image sizes are registered against the v6 "Quiet Press" prototype's actual
 * CSS aspect-ratio declarations (confirmed by reading assets/css/main.css
 * directly, per Phase 1's audit — not assumed), so front-end crops line up
 * with object-fit: cover without letterboxing or client-side re-cropping:
 *
 * - shola_card        3:2  — .card-media          (main.css §09)
 * - shola_article_hero 21:9 — .article-hero-media  (main.css §12)
 * - shola_issue_cover  3:4  — .issue-cover          (main.css §14, single issue/document hero)
 * - shola_issue_card   3:4  — .issue-card-media     (main.css §14, issue archive grid thumbnail)
 * - shola_hero_wide         — .hero-media (main.css §10): viewport-height-based,
 *   no fixed CSS aspect-ratio; registered oversized landscape so object-fit:
 *   cover has enough source to crop against at any viewport.
 * - shola_hero_minimal_cover 2:3 — .hero-pub-card-minimal-cover (main.css §10.3b,
 *   hero_section: minimal_cover) — deliberately its own size rather than reusing
 *   shola_issue_cover (3:4): Farhad's explicit spec for this layout's cover was
 *   "maybe two by three," a taller/narrower ratio than the 3:4 book-cover crop
 *   used everywhere else issue covers appear.
 * - .selected-row-media (main.css §11, گزیده‌ها section) deliberately reuses
 *   shola_card above rather than its own size — added 2026-09-16 as a new
 *   shola_selected_square (1:1) crop, then switched to shola_card the same
 *   day once Farhad flagged that a portrait/square cover there matched this
 *   site's *publication*-cover convention (shola_issue_cover, shola_
 *   hero_minimal_cover — both portrait) rather than its *article*-cover
 *   convention, for a section that exclusively curates articles/reports.
 *   Reusing the existing 3:2 size keeps that consistent rather than
 *   maintaining a second, now-pointless near-duplicate registration.
 *
 * .card-mini .card-media (16:10) exists in the CSS but is not used by any of
 * the 23 v6 pages (confirmed by grep in Phase 1.1) — not registered until a
 * template actually needs it, per the no-premature-abstraction rule.
 *
 * @return void
 */
function shola_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	/*
	 * Sized for the client's actual flag logo (2026-09-14, `logo`
	 * masthead_section layout) — 503×482px source, near-square but not
	 * exact, so both dimensions are flexible rather than forcing a crop
	 * to a fixed ratio. 240×240 is a recommended-quality baseline (the
	 * header displays it much smaller — main.css §05 — but a sharper
	 * source avoids a blurry upload on high-density/retina screens),
	 * not the actual render size.
	 */
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 240,
			'width'       => 240,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);
	add_theme_support( 'responsive-embeds' );

	/*
	 * The IA doc's content model treats مقاله/یادداشت (article/note) as one
	 * native `post` type with no distinguishing field of its own (Phase
	 * 3.3 didn't define one). v6's card component displays "یادداشت"
	 * instead of "مقاله" for shorter/lighter dispatch-style posts
	 * (main.css §09 .type-label) — mapped onto WP's native `aside` post
	 * format rather than a new custom meta field, since that's exactly
	 * what this format is for and avoids adding content-model surface for
	 * a single display-label distinction.
	 */
	add_theme_support( 'post-formats', array( 'aside' ) );

	/*
	 * The v6 popup menu (main.css §06) has four columns. Topics and
	 * Publications were originally generated straight from the
	 * `topic`/`publication` taxonomies via a hardcoded slug order
	 * (Phase 3.2) — found by Farhad (2026-08-08) to fail the IA doc's
	 * "editable by staff without a developer" requirement: a newly added
	 * topic term never appeared, since the order was a fixed PHP array,
	 * not menu data. Fixed by registering two more real locations here so
	 * all four popup columns are genuine `wp_nav_menu()` locations;
	 * `shola_get_topic_slugs_ordered()` / `shola_get_publication_slugs_
	 * ordered()` (inc/template-tags.php) now read the assigned menu's
	 * item order instead of a hardcoded array, with the old hardcoded
	 * array kept only as a last-resort fallback. See docs/CHANGELOG.md
	 * 2026-08-08. The footer has two further curated lists (a 3-of-6
	 * topic subset, and a site-links column) that are also editor-
	 * manageable menus — registered separately since they're visually and
	 * structurally distinct locations, not the same content repeated.
	 */
	register_nav_menus(
		array(
			'menu_topics'       => __( 'منو — موضوعات', 'shola-jawid' ),
			'menu_publications' => __( 'منو — نشریات', 'shola-jawid' ),
			'menu_sections'     => __( 'منو — بخش‌ها', 'shola-jawid' ),
			'menu_more'         => __( 'منو — بیشتر', 'shola-jawid' ),
			'footer_topics'     => __( 'پاورقی — موضوعات منتخب', 'shola-jawid' ),
			'footer_site'       => __( 'پاورقی — پیوندهای سایت', 'shola-jawid' ),
		)
	);

	add_image_size( 'shola_card', 800, 533, true );
	add_image_size( 'shola_article_hero', 1600, 686, true );
	add_image_size( 'shola_issue_cover', 600, 800, true );
	add_image_size( 'shola_issue_card', 375, 500, true );
	add_image_size( 'shola_hero_wide', 1920, 1080, true );
	add_image_size( 'shola_hero_minimal_cover', 640, 960, true );
}
add_action( 'after_setup_theme', 'shola_setup' );

/**
 * One-time seed for the four popup-menu locations (menu_topics,
 * menu_publications, menu_sections, menu_more): creates and assigns a real
 * `wp_nav_menu()` menu for each, pre-populated with today's v6 default
 * order/content, so Appearance → Menus shows honest, editable menus from
 * the start instead of an empty screen backed by invisible fallback logic.
 * Farhad's explicit call (2026-08-08) over a fallback-only approach — see
 * docs/CHANGELOG.md.
 *
 * Guarded by a persisted per-location flag (`shola_seeded_nav_menus`
 * option) so each location is seeded exactly once — not re-run on every
 * admin page load, and not re-created if an editor later deliberately
 * unassigns/empties the menu at that location. If menu creation fails for
 * a location (e.g. a name collision), the flag is left unset so it's
 * retried on the next admin_init rather than silently marked done.
 *
 * @return void
 */
function shola_maybe_seed_nav_menus() {
	$seeded = get_option( 'shola_seeded_nav_menus', array() );

	$to_seed = array(
		'menu_topics'       => array(
			'name'  => __( 'موضوعات', 'shola-jawid' ),
			'items' => array_map(
				static function ( $slug ) {
					return array(
						'type'     => 'taxonomy',
						'taxonomy' => 'topic',
						'slug'     => $slug,
					);
				},
				// Phase C topic migration (2026-08-24, docs/CHANGELOG.md): nine
				// terms, this exact client-specified order — was six
				// (economy, world, afghanistan, women,
				// international-movement, science-and-art).
				array( 'world', 'afghanistan', 'labor', 'women', 'politics', 'economy', 'science-and-art', 'international-communist-movement', 'afghanistan-left-movement' )
			),
		),
		'menu_publications' => array(
			'name'  => __( 'نشریات', 'shola-jawid' ),
			'items' => array_map(
				static function ( $slug ) {
					return array(
						'type'     => 'taxonomy',
						'taxonomy' => 'publication',
						'slug'     => $slug,
					);
				},
				array( 'shola-jawid', 'a-world-to-win' )
			),
		),
		'menu_sections'     => array(
			'name'  => __( 'بخش‌ها', 'shola-jawid' ),
			'items' => array(
				array(
					'type'  => 'custom',
					'url'   => home_url( '/' ),
					'title' => __( 'صفحهٔ اصلی', 'shola-jawid' ),
				),
				array(
					'type'  => 'custom',
					'url'   => home_url( '/publications/' ),
					'title' => __( 'نشرات', 'shola-jawid' ),
				),
				array(
					'type'  => 'custom',
					'url'   => home_url( '/library/' ),
					'title' => __( 'کتابخانه', 'shola-jawid' ),
				),
				array(
					'type'  => 'custom',
					'url'   => home_url( '/party-documents/' ),
					'title' => __( 'اسناد حزب', 'shola-jawid' ),
				),
				array(
					'type'  => 'custom',
					'url'   => home_url( '/topics/' ),
					'title' => __( 'همهٔ موضوعات', 'shola-jawid' ),
				),
			),
		),
		'menu_more'         => array(
			'name'  => __( 'بیشتر', 'shola-jawid' ),
			'items' => array(
				array(
					'type'  => 'custom',
					'url'   => home_url( '/announcements/' ),
					'title' => __( 'اطلاعیه‌ها', 'shola-jawid' ),
				),
				array(
					'type'  => 'custom',
					'url'   => home_url( '/about/' ),
					'title' => __( 'دربارهٔ ما', 'shola-jawid' ),
				),
				array(
					'type'  => 'custom',
					'url'   => home_url( '/contact/' ),
					'title' => __( 'ارتباط با حزب', 'shola-jawid' ),
				),
				array(
					'type'  => 'custom',
					'url'   => home_url( '/search/' ),
					'title' => __( 'جست‌وجو در آرشیو', 'shola-jawid' ),
				),
			),
		),
	);

	$locations = get_theme_mod( 'nav_menu_locations', array() );
	$changed   = false;

	foreach ( $to_seed as $location => $config ) {
		if ( ! empty( $seeded[ $location ] ) ) {
			continue;
		}

		$menu_id = wp_create_nav_menu( $config['name'] );
		if ( is_wp_error( $menu_id ) ) {
			continue;
		}

		$position = 1;
		foreach ( $config['items'] as $item ) {
			$item_args = array(
				'menu-item-status'   => 'publish',
				'menu-item-position' => $position,
			);

			if ( 'taxonomy' === $item['type'] ) {
				$term = get_term_by( 'slug', $item['slug'], $item['taxonomy'] );
				if ( ! $term ) {
					continue;
				}
				$item_args['menu-item-type']      = 'taxonomy';
				$item_args['menu-item-object']    = $item['taxonomy'];
				$item_args['menu-item-object-id'] = $term->term_id;
				$item_args['menu-item-title']     = $term->name;
			} else {
				$item_args['menu-item-type']  = 'custom';
				$item_args['menu-item-title'] = $item['title'];
				$item_args['menu-item-url']   = $item['url'];
			}

			wp_update_nav_menu_item( $menu_id, 0, $item_args );
			++$position;
		}

		$locations[ $location ] = $menu_id;
		$seeded[ $location ]    = true;
		$changed                = true;
	}

	if ( $changed ) {
		set_theme_mod( 'nav_menu_locations', $locations );
		update_option( 'shola_seeded_nav_menus', $seeded );
	}
}
add_action( 'admin_init', 'shola_maybe_seed_nav_menus' );

/**
 * One-time seed for the ترجمه (Translation, renamed from گزیده‌ها/Selected
 * 2026-09-27 — this seed only runs for a fresh install; an already-existing
 * `selected` page's post_title must be updated manually in wp-admin, this
 * code can't retroactively rename it) archive page — added 2026-09-16, per
 * Farhad relaying the client's request for a homepage "Selected" section
 * (sticky articles/reports, see front-page.php) with a link to its own
 * paginated archive. Same reasoning as shola_maybe_seed_nav_menus() above:
 * auto-create the real WP Page and assign it `page-selected.php` so the
 * archive exists and is reachable from day one, instead of relying on Farhad
 * to manually create a page and pick the right template in wp-admin.
 *
 * Guarded by a persisted flag (`shola_seeded_selected_page` option), same
 * once-only/retry-on-failure behavior as the nav-menu seed above. Slug is
 * ASCII (`selected`) with a Persian title/on-page label, matching this
 * theme's existing convention (e.g. `party-documents`) of ASCII URLs with
 * Persian-facing content.
 *
 * @return void
 */
function shola_maybe_seed_selected_page() {
	if ( get_option( 'shola_seeded_selected_page' ) ) {
		return;
	}

	$existing = get_page_by_path( 'selected' );
	if ( $existing ) {
		update_option( 'shola_seeded_selected_page', true );
		return;
	}

	$page_id = wp_insert_post(
		array(
			'post_title'   => __( 'ترجمه', 'shola-jawid' ),
			'post_name'    => 'selected',
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_content' => '',
		)
	);

	if ( is_wp_error( $page_id ) || ! $page_id ) {
		return;
	}

	update_post_meta( $page_id, '_wp_page_template', 'page-selected.php' );
	update_option( 'shola_seeded_selected_page', true );
}
add_action( 'admin_init', 'shola_maybe_seed_selected_page' );

/**
 * One-time seed for the تراکت‌ها (Leaflets) archive page — added
 * 2026-09-17, same reasoning/pattern as shola_maybe_seed_selected_page()
 * above: auto-create the real WP Page and assign it `page-leaflets.php` so
 * the archive exists and is reachable from day one.
 *
 * Deliberately not added to any nav menu location here — Farhad's
 * explicit instruction (2026-09-17) was to leave this reachable only via
 * the homepage teaser's link for now, pending a separate confirmation with
 * the client about whether it belongs in the main navigation. The page
 * itself has no dependency on being in a menu, so it can be added to one
 * later with zero rework.
 *
 * @return void
 */
function shola_maybe_seed_leaflets_page() {
	// Versioned flag: the first seed can be marked done on a site where the page was later removed (production, 2026-12-29).
	if ( 2 === (int) get_option( 'shola_seeded_leaflets_page' ) ) {
		return;
	}

	$existing = get_page_by_path( 'leaflets' );
	if ( $existing ) {
		if ( 'publish' !== $existing->post_status ) {
			wp_publish_post( $existing );
		}
		update_option( 'shola_seeded_leaflets_page', 2 );
		return;
	}

	$page_id = wp_insert_post(
		array(
			'post_title'   => __( 'تراکت‌ها', 'shola-jawid' ),
			'post_name'    => 'leaflets',
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_content' => '',
		)
	);

	if ( is_wp_error( $page_id ) || ! $page_id ) {
		return;
	}

	update_post_meta( $page_id, '_wp_page_template', 'page-leaflets.php' );
	update_option( 'shola_seeded_leaflets_page', 2 );
}
add_action( 'admin_init', 'shola_maybe_seed_leaflets_page' );

/**
 * One-time seed for the موضوعات (Topics) listing page — added 2026-10-02
 * (spec-audit gap #38), same pattern as shola_maybe_seed_selected_page()/
 * shola_maybe_seed_leaflets_page() above. page-topics.php's own docblock
 * has always said "Applies to the Page with slug `topics`," but unlike
 * those two, nothing ever actually created that Page — every "همهٔ
 * موضوعات" link sitewide (inc/setup.php's own menu_sections seed,
 * shola_fallback_menu_sections(), shola_fallback_footer_topics()) has
 * been pointing at a page nothing in code ever creates, since this
 * seeder was simply never written alongside the other two.
 *
 * @return void
 */
function shola_maybe_seed_topics_page() {
	if ( get_option( 'shola_seeded_topics_page' ) ) {
		return;
	}

	$existing = get_page_by_path( 'topics' );
	if ( $existing ) {
		update_option( 'shola_seeded_topics_page', true );
		return;
	}

	$page_id = wp_insert_post(
		array(
			'post_title'   => __( 'موضوعات', 'shola-jawid' ),
			'post_name'    => 'topics',
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_content' => '',
		)
	);

	if ( is_wp_error( $page_id ) || ! $page_id ) {
		return;
	}

	update_post_meta( $page_id, '_wp_page_template', 'page-topics.php' );
	update_option( 'shola_seeded_topics_page', true );
}
add_action( 'admin_init', 'shola_maybe_seed_topics_page' );

/**
 * One-time seed for the گزارش (Reports) full-archive page — added
 * 2026-10-03, after Farhad reported `/reports/` 404ing on production
 * while working fine locally. Confirmed live on the local DB: the Page
 * exists there (ID 200, created manually at some point, not by any
 * seeder) but — unlike shola_maybe_seed_selected_page()/
 * shola_maybe_seed_leaflets_page()/shola_maybe_seed_topics_page() above —
 * no seeder for this one was ever written, so the Page genuinely never
 * existed on production. Unlike #38 (topics), this was a real, currently
 * live 404 for site visitors, not a safety net for a hypothetical future
 * deletion. page-reports.php's own docblock has always said "Applies to
 * the Page with slug `reports`."
 *
 * @return void
 */
function shola_maybe_seed_reports_page() {
	if ( get_option( 'shola_seeded_reports_page' ) ) {
		return;
	}

	$existing = get_page_by_path( 'reports' );
	if ( $existing ) {
		update_option( 'shola_seeded_reports_page', true );
		return;
	}

	$page_id = wp_insert_post(
		array(
			'post_title'   => __( 'گزارش', 'shola-jawid' ),
			'post_name'    => 'reports',
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_content' => '',
		)
	);

	if ( is_wp_error( $page_id ) || ! $page_id ) {
		return;
	}

	update_post_meta( $page_id, '_wp_page_template', 'page-reports.php' );
	update_option( 'shola_seeded_reports_page', true );
}
add_action( 'admin_init', 'shola_maybe_seed_reports_page' );

/**
 * Adds an اسناد حزب item to the already-seeded «بخش‌ها» (menu_sections)
 * popup-menu location — added 2026-09-04 alongside the new
 * `party_document` CPT. shola_maybe_seed_nav_menus() above only ever
 * seeds a location once (by design, so it never fights an editor's own
 * later edits), so it can't retroactively add this to a menu that
 * already exists on every site that was live before this change. This is
 * a separate, narrower self-healing check: look for an item pointing at
 * /party-documents/ in whatever menu is currently assigned to
 * menu_sections, and add one if it's missing — safe to run on every
 * admin_init since it no-ops the moment the item exists, including after
 * an editor removes it on purpose (mirrors the "don't fight deliberate
 * removal" reasoning already established for seed_publication_periods()
 * in shola-core, just applied to a menu item instead of a term) — so
 * this only ever adds the item once, not forever.
 *
 * @return void
 */
function shola_maybe_add_party_documents_menu_item() {
	if ( get_option( 'shola_added_party_documents_menu_item' ) ) {
		return;
	}

	$locations = get_theme_mod( 'nav_menu_locations', array() );
	$menu_id   = isset( $locations['menu_sections'] ) ? (int) $locations['menu_sections'] : 0;

	if ( ! $menu_id || ! wp_get_nav_menu_object( $menu_id ) ) {
		return;
	}

	$target_url = home_url( '/party-documents/' );
	$has_item   = false;
	foreach ( (array) wp_get_nav_menu_items( $menu_id ) as $item ) {
		if ( untrailingslashit( $item->url ) === untrailingslashit( $target_url ) ) {
			$has_item = true;
			break;
		}
	}

	if ( ! $has_item ) {
		wp_update_nav_menu_item(
			$menu_id,
			0,
			array(
				'menu-item-status' => 'publish',
				'menu-item-type'   => 'custom',
				'menu-item-title'  => __( 'اسناد حزب', 'shola-jawid' ),
				'menu-item-url'    => $target_url,
			)
		);
	}

	update_option( 'shola_added_party_documents_menu_item', 1 );
}
add_action( 'admin_init', 'shola_maybe_add_party_documents_menu_item' );

/**
 * Adds a گزارش item to the «بخش‌ها» menu once, if it has none — same
 * reasoning as shola_maybe_add_party_documents_menu_item() above.
 *
 * @return void
 */
function shola_maybe_add_reports_menu_item() {
	if ( get_option( 'shola_added_reports_menu_item' ) ) {
		return;
	}

	$locations = get_nav_menu_locations();
	$menu_id   = isset( $locations['menu_sections'] ) ? (int) $locations['menu_sections'] : 0;
	if ( ! $menu_id || ! wp_get_nav_menu_object( $menu_id ) ) {
		return;
	}

	foreach ( (array) wp_get_nav_menu_items( $menu_id ) as $item ) {
		if ( '/reports' === untrailingslashit( (string) wp_parse_url( $item->url, PHP_URL_PATH ) ) ) {
			update_option( 'shola_added_reports_menu_item', 1 );
			return;
		}
	}

	$item_id = wp_update_nav_menu_item(
		$menu_id,
		0,
		array(
			'menu-item-status' => 'publish',
			'menu-item-type'   => 'custom',
			// Not translated: the stored title is the Persian one, even when an editor's dashboard is in English.
			'menu-item-title'  => 'گزارش',
			'menu-item-url'    => home_url( '/reports/' ),
		)
	);

	if ( ! is_wp_error( $item_id ) ) {
		update_option( 'shola_added_reports_menu_item', 1 );
	}
}
add_action( 'admin_init', 'shola_maybe_add_reports_menu_item' );

/**
 * On an English page: removes popup-menu items with no published
 * English content yet, and rewrites the URL and label of every item
 * that stays (they're all seeded once as hardcoded Persian WP posts,
 * never re-evaluated per request). Persian pages are untouched.
 *
 * @param \WP_Post[] $items Menu item objects.
 * @param object     $args  wp_nav_menu()'s own args object (has ->theme_location).
 * @return \WP_Post[]
 */
function shola_hide_empty_language_nav_items( $items, $args ) {
	if ( ! in_array( $args->theme_location, array( 'menu_sections', 'menu_more' ), true ) ) {
		return $items;
	}
	if ( 'en' !== \SholaCore\Language::current() ) {
		return $items;
	}

	// English labels for every seeded nav item's path — the stored title is permanent Persian text otherwise.
	$english_labels = array(
		'/'                    => 'Home',
		'/topics/'             => 'All Topics',
		'/search/'             => 'Search the Archive',
		'/publications/'       => 'Publications',
		'/library/'            => 'Library',
		'/party-documents/'    => 'Party Documents',
		'/party-publications/' => 'Party Publications',
		'/reports/'            => 'Reports',
		'/leaflets/'           => 'Leaflets',
		'/editors-picks/'      => "Editor's Picks",
		'/selected/'           => 'Translations',
		'/announcements/'      => 'Announcements',
		'/about/'              => 'About Us',
		'/contact/'            => 'Contact Us',
	);

	$always_show = array( '/', '/topics/', '/search/' );

	$path_content_checks = array(
		'/publications/'       => array( 'post_type' => 'issue' ),
		'/library/'            => array( 'post_type' => 'document' ),
		'/party-publications/' => array( 'post_type' => 'party_publication' ),
		'/party-documents/'    => array( 'post_type' => 'party_document' ),
		'/leaflets/'           => array( 'post_type' => 'leaflet' ),
		'/announcements/'      => array( 'post_type' => 'announcement' ),
		'/editors-picks/'      => array( 'post_type' => 'editors_pick' ),
		'/selected/'           => array(
			'post_type'  => 'post',
			'meta_key'   => 'shcore_is_selected', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- small, bounded flag, same pattern used everywhere else this key appears.
			'meta_value' => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		),
		'/reports/'            => array(
			'post_type' => 'post',
			'tax_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- small, single-term taxonomy, not a scale concern.
				array(
					'taxonomy' => 'report',
					'field'    => 'slug',
					'terms'    => 'reports',
				),
			),
		),
	);

	foreach ( $items as $key => $item ) {
		$path = untrailingslashit( (string) wp_parse_url( $item->url, PHP_URL_PATH ) );
		$path = preg_replace( '#^/en(?=/|$)#', '', $path ) . '/';

		// Links to other websites: keep, unless their name is Persian.
		$host = wp_parse_url( $item->url, PHP_URL_HOST );
		if ( $host && wp_parse_url( home_url(), PHP_URL_HOST ) !== $host ) {
			if ( preg_match( '/\p{Arabic}/u', $item->title ) ) {
				unset( $items[ $key ] );
			}
			continue;
		}

		if ( isset( $english_labels[ $path ] ) ) {
			$item->title = $english_labels[ $path ];
		}

		if ( in_array( $path, $always_show, true ) ) {
			// Fixed-path structural targets (home, موضوعات, جست‌وجو) — never
			// hidden, but still need the /en/ prefix so staying on an
			// English page doesn't bounce the reader back to Persian.
			$item->url = home_url( '/en' . ( '/' === $path ? '/' : $path ) );
			continue;
		}

		if ( isset( $path_content_checks[ $path ] ) ) {
			if ( ! shola_lang_has_content( $path_content_checks[ $path ] ) ) {
				unset( $items[ $key ] );
				continue;
			}
			// Same reasoning as $always_show above — the stored URL is Persian regardless.
			$item->url = home_url( '/en' . $path );
			continue;
		}

		$page = get_page_by_path( trim( $path, '/' ) );
		if ( $page instanceof WP_Post ) {
			if ( ! shola_page_has_english_version( $page->ID ) ) {
				unset( $items[ $key ] );
				continue;
			}
			// Genuine editorial Page — resolve via its real pairing, not just an /en/ prefix.
			$item->url = shola_get_paired_url_or_fallback( $page, 'en', home_url( '/en/' ) );
			if ( ! isset( $english_labels[ $path ] ) ) {
				$item->title = get_the_title( (int) get_post_meta( $page->ID, 'shcore_translation_id', true ) );
			}
			continue;
		}

		// A category uses its English name; it is hidden until it has one.
		$term = 'taxonomy' === $item->type ? get_term( (int) $item->object_id ) : null;
		if ( $term instanceof WP_Term && \SholaCore\Category_Manager::term_matches_language( $term, 'en' ) ) {
			$item->title = shola_get_term_label( $term, 'en' );
			$item->url   = shola_build_term_link_for_lang( $term, 'en' );
			continue;
		}

		// Any other link with a Persian name has no English version.
		if ( preg_match( '/\p{Arabic}/u', $item->title ) ) {
			unset( $items[ $key ] );
		}
	}

	return array_values( $items );
}
add_filter( 'wp_nav_menu_objects', 'shola_hide_empty_language_nav_items', 10, 2 );

/**
 * Keeps the Topics/Publications/Collections taxonomy panels always
 * available in the Appearance → Menus "Add menu items" sidebar.
 *
 * Found by Farhad (2026-08-08): the panels didn't appear at all, which
 * looked like a taxonomy-registration bug — but `get_taxonomy('topic')`
 * confirmed `show_in_nav_menus` was already correctly `true` (verified
 * directly against the site's database; see docs/CHANGELOG.md for the
 * full investigation). The actual cause was a saved per-user Screen
 * Options preference: his account's `metaboxhidden_nav-menus` user meta
 * already listed `add-topic`/`add-publication`/`add-collection` as
 * hidden. WP core's `default_hidden_meta_boxes` filter only runs when a
 * user has *no* saved preference for the screen yet (see
 * `get_hidden_meta_boxes()` in wp-admin/includes/screen.php) — since his
 * account already had one, that filter would never have reached him.
 * `hidden_meta_boxes` runs unconditionally regardless of any saved
 * preference, so it's used here instead, guaranteeing these three panels
 * stay visible for every current and future admin/editor account without
 * needing to touch anyone's stored usermeta directly.
 *
 * Trade-off worth knowing: this makes the three panels permanently
 * un-hideable via Screen Options for anyone. Considered correct for
 * taxonomies this central to the site's editorial workflow (topics and
 * publications must be addable to a menu without a developer, per the IA
 * doc), rather than something to leave as a fragile per-user setting.
 *
 * @param string[]   $hidden Meta box IDs currently hidden on this screen.
 * @param \WP_Screen $screen Current screen object.
 * @return string[]
 */
function shola_always_show_taxonomy_nav_menu_panels( $hidden, $screen ) {
	if ( 'nav-menus' !== $screen->id ) {
		return $hidden;
	}
	return array_diff( $hidden, array( 'add-topic', 'add-publication', 'add-collection' ) );
}
add_filter( 'hidden_meta_boxes', 'shola_always_show_taxonomy_nav_menu_panels', 10, 2 );

/**
 * Light-touch admin footer credit line, per CLAUDE.md §7.6.
 *
 * @param string $text Default admin footer text.
 * @return string
 */
function shola_admin_footer_text( $text ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- required by the admin_footer_text filter signature; this callback replaces the text entirely rather than modifying it.
	return sprintf(
		/* translators: %s: linked author name, not translatable. */
		__( 'ساخته‌شده با قالب شعله جاوید، توسط %s', 'shola-jawid' ),
		'<a href="https://github.com/farhadcodes" target="_blank" rel="noopener">Farhad Farhaad</a>'
	);
}
add_filter( 'admin_footer_text', 'shola_admin_footer_text' );

/**
 * Soft-dependency admin notice: the theme owns no content-model logic
 * (CPTs/taxonomies/meta live in the shola-core plugin, per CLAUDE.md §2),
 * so it must degrade gracefully — never fatal — if that plugin is
 * inactive. Shows a dismissible notice instead of a white screen.
 *
 * @return void
 */
function shola_maybe_show_missing_plugin_notice() {
	if ( 'shola-jawid' !== get_template() ) {
		return;
	}

	if ( ! function_exists( 'is_plugin_active' ) ) {
		include_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	if ( is_plugin_active( 'shola-core/shola-core.php' ) ) {
		return;
	}
	?>
	<div class="notice notice-warning is-dismissible">
		<p>
			<?php
			esc_html_e(
				'برای عملکرد کامل نشریه (شماره‌ها، اسناد، اطلاعیه‌ها)، افزونهٔ «Shola Core» باید نصب و فعال باشد.',
				'shola-jawid'
			);
			?>
		</p>
	</div>
	<?php
}
add_action( 'admin_notices', 'shola_maybe_show_missing_plugin_notice' );

/**
 * Visitors get a short "back soon" page while Shola Core is switched off or
 * older than this theme needs, instead of an error page.
 *
 * @return void
 */
function shola_show_missing_plugin_page() {
	if ( method_exists( '\SholaCore\Language', 'url_in_language' ) ) {
		return;
	}

	$message = esc_html__( 'سایت در حال به‌روزرسانی است. لطفاً کمی بعد دوباره سر بزنید.', 'shola-jawid' );
	if ( current_user_can( 'activate_plugins' ) ) {
		$message .= '</p><p>' . esc_html__( 'برای مدیر: افزونهٔ «Shola Core» را فعال یا به‌روز کنید.', 'shola-jawid' );
	}
	wp_die( '<p>' . wp_kses_post( $message ) . '</p>', esc_html( get_bloginfo( 'name' ) ), array( 'response' => 503 ) );
}
add_action( 'template_redirect', 'shola_show_missing_plugin_page', 0 );

/**
 * Stops WordPress's own `WP::handle_404()` from 404ing a real, in-range
 * page of a template's SECONDARY WP_Query — bug fix, 2026-09-10,
 * caught live by Farhad clicking page 2 of a real search (and, once
 * investigated further, page 2 of a topic archive and of انتشارات
 * حزب's own listing too).
 *
 * search.php and archive-announcement.php paginate the *real* main
 * query (`have_posts()`/`$GLOBALS['wp_query']` directly) and were
 * never affected by this — but every taxonomy archive template
 * (taxonomy-topic.php, taxonomy-collection.php, taxonomy-
 * publication.php) and every custom listing Page (page-reports.php,
 * page-party-publications.php, page-party-documents.php) builds its
 * OWN separate `new WP_Query(...)` for the actual listing, with its
 * own `posts_per_page`/`paged`. Two things were tried and confirmed
 * NOT to work before this, so the reasoning is recorded here rather
 * than silently discarded: (1) setting
 * `$GLOBALS['wp_query']->max_num_pages` from inside the template did
 * nothing — WordPress decides 404 status *before* the template file
 * is even loaded; (2) filtering `redirect_canonical` also did nothing
 * — that filter only fires when core has already decided on a
 * *redirect* URL, but this is a straight `set_404()` call inside
 * `WP::handle_404()` (`wp-includes/class-wp.php`), which never
 * produces a redirect URL to filter in the first place. For a static
 * Page specifically, `handle_404()` treats `paged > 1` as "which
 * `<!--nextpage-->` split of this Page's own content", and 404s it
 * since these Pages don't use that content-splitting feature at all;
 * for a taxonomy archive, the *main* query's `max_num_pages` reflects
 * WordPress's site-wide default per-page setting, not the template's
 * own `posts_per_page => 6`/`9`, so a `paged` value the template's own
 * secondary query considers valid can still look out-of-range to the
 * main query `handle_404()` actually checks.
 *
 * Fixed via `pre_handle_404` (added in WP 4.4 specifically as the
 * documented override point for `WP::handle_404()`'s own decision):
 * returning true skips WordPress's default 404 logic entirely for a
 * paged request on one of the specific taxonomies/page slugs known to
 * build their own secondary listing query, letting the template's own
 * `have_posts()` check decide what to render instead — real content on
 * a genuine page, or the template's own "no results" state if not,
 * never a hard 404 for a page number the template itself considers
 * valid.
 *
 * @param bool     $preempt Whether to short-circuit default 404 handling.
 * @param WP_Query $query   The (main) query object being checked.
 * @return bool
 */
function shola_skip_404_for_secondary_query_pagination( $preempt, $query ) {
	if ( $preempt || (int) $query->get( 'paged' ) < 2 ) {
		return $preempt;
	}

	// `party_document_category` added 2026-09-24 alongside the new
	// taxonomy-party_document_category.php archive template — same
	// secondary-WP_Query pagination shape as `collection`'s own archive,
	// so it needs the exact same fix.
	// `party-documents` removed 2026-09-25 -- page-party-documents.php no
	// longer runs a paginated secondary query at all (its flat document
	// grid was removed the same day; it's tiles-only now).
	$paginated_taxonomies = array( 'topic', 'collection', 'publication', 'party_document_category' );
	$paginated_pages      = array( 'party-publications', 'reports', 'leaflets', 'selected' );

	if ( $query->is_tax( $paginated_taxonomies ) || $query->is_page( $paginated_pages ) ) {
		return true;
	}

	return $preempt;
}
add_filter( 'pre_handle_404', 'shola_skip_404_for_secondary_query_pagination', 10, 2 );

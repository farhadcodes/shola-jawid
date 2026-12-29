<?php
/**
 * Registers the issue, document, party_publication, party_document,
 * leaflet, and announcement custom post types.
 *
 * Regular articles/notes (مقاله/یادداشت) use WP's native `post` type per
 * the IA doc's content model — no CPT needed there, only the `topic`
 * taxonomy (Phase 3.2).
 *
 * @package SholaCore
 */

namespace SholaCore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Post type registration for issue, document, party_publication, and
 * announcement.
 */
class Post_Types {

	/**
	 * Hook registration.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_types' ) );
		add_action( 'init', array( __CLASS__, 'register_rewrite_tags' ) );
		add_action( 'init', array( __CLASS__, 'register_pagination_collision_fixes' ) );
		add_filter( 'post_type_link', array( __CLASS__, 'filter_issue_permalink' ), 10, 2 );
		add_filter( 'post_type_link', array( __CLASS__, 'filter_document_permalink' ), 10, 2 );
		add_filter( 'post_type_link', array( __CLASS__, 'filter_party_document_permalink' ), 10, 2 );
		add_action( 'admin_init', array( __CLASS__, 'maybe_flush_rewrite_rules_for_party_document' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_flush_rewrite_rules_for_editors_pick' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_flush_rewrite_rules_for_new_version' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'include_cpts_in_search' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'set_announcement_archive_posts_per_page' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'set_editors_pick_archive_posts_per_page' ) );
		add_filter( 'query_vars', array( __CLASS__, 'register_search_type_query_var' ) );
	}

	/**
	 * Registers `result_type`, the query var behind search.php's filter
	 * tabs (همه/مقاله/یادداشت/شمارهٔ نشریه/سند کتابخانه).
	 *
	 * @param string[] $vars Public query vars.
	 * @return string[]
	 */
	public static function register_search_type_query_var( $vars ) {
		$vars[] = 'result_type';
		return $vars;
	}

	/**
	 * Native front-end search (`search.php`) must return articles/notes
	 * (`post`), issues, documents, party publications, and party documents
	 * together by default, per IA doc SRCH row and `body-search.html`'s
	 * mixed result list (`party_publication` added 2026-09-02,
	 * `party_document` added 2026-09-04, both alongside their own CPT) —
	 * `announcement` is deliberately excluded, it never appears in v6's
	 * search results or its filter-tab list. Also backs search.php's
	 * filter tabs via the `result_type` query var: مقاله (article,
	 * excludes the aside post format), یادداشت (note, the aside post
	 * format), شمارهٔ نشریه (issue), سند کتابخانه (document), انتشارات
	 * حزب (party_publication), اسناد حزب (party_document). Only touches
	 * the main front-end search query, never wp-admin or any other query
	 * on the site.
	 *
	 * @param WP_Query $query The query being modified.
	 * @return void
	 */
	public static function include_cpts_in_search( $query ) {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
			return;
		}

		/*
		 * Explicit posts-per-page, 2026-10-01 (spec-audit gap B12) — this
		 * query previously relied on the site's Settings -> Reading
		 * default (10 currently, but that's an admin-editable global, not
		 * something this template should silently depend on). 20 matches
		 * the spec's one stated pagination rule ("هرگاه مطالب یک صفحه از
		 * ۲۰ مورد بیشتر شد، بقیه به صفحات بعدی تقسیم شوند" — docs' own
		 * general archive-pagination rule, the same one breadcrumbs sit
		 * next to in the spec), not the unrelated "30" an earlier pass of
		 * this project's own gap audit had guessed at with no spec basis.
		 */
		$query->set( 'posts_per_page', 20 );

		$type = sanitize_key( (string) $query->get( 'result_type' ) );

		// Arabic keyboards type ي and ك; the site's texts use ی and ک.
		$query->set( 's', str_replace( array( 'ي', 'ك' ), array( 'ی', 'ک' ), (string) $query->get( 's' ) ) );

		switch ( $type ) {
			case 'article':
				$query->set( 'post_type', 'post' );
				$query->set(
					'tax_query', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- small, fixed-vocabulary taxonomy, not a scale concern.
					array(
						array(
							'taxonomy' => 'post_format',
							'field'    => 'slug',
							'terms'    => array( 'post-format-aside' ),
							'operator' => 'NOT IN',
						),
					)
				);
				break;

			case 'note':
				$query->set( 'post_type', 'post' );
				$query->set( 'post_format', 'aside' );
				break;

			case 'issue':
				$query->set( 'post_type', 'issue' );
				break;

			case 'document':
				$query->set( 'post_type', 'document' );
				break;

			case 'party_publication':
				$query->set( 'post_type', 'party_publication' );
				break;

			case 'party_document':
				$query->set( 'post_type', 'party_document' );
				break;

			default:
				$post_type = $query->get( 'post_type' );
				if ( empty( $post_type ) || 'any' === $post_type ) {
					$query->set( 'post_type', array( 'post', 'issue', 'document', 'party_publication', 'party_document' ) );
				}
				break;
		}
	}

	/**
	 * Explicit posts-per-page for اطلاعیه‌ها's archive — added 2026-10-01
	 * (spec-audit gap B12). archive-announcement.php's loop runs the
	 * native main query directly (no custom WP_Query of its own, unlike
	 * every other archive template on the site), so it previously
	 * inherited whatever Settings -> Reading's "Blog pages show at most"
	 * value happened to be — an admin-editable global this template
	 * should not silently depend on. 20 matches the same spec pagination
	 * rule `include_cpts_in_search()` above was just given.
	 *
	 * @param \WP_Query $query The query being modified.
	 * @return void
	 */
	public static function set_announcement_archive_posts_per_page( $query ) {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive( 'announcement' ) ) {
			return;
		}

		$query->set( 'posts_per_page', 20 );
	}

	/**
	 * Explicit posts-per-page for گزیده‌ها's archive — added 2026-10-01,
	 * same reasoning and pattern as set_announcement_archive_posts_per_page()
	 * just above: archive-editors_pick.php runs the native main query, not
	 * its own WP_Query, so this is the only place to cap it rather than
	 * silently inheriting Settings -> Reading's global default.
	 *
	 * @param \WP_Query $query The query being modified.
	 * @return void
	 */
	public static function set_editors_pick_archive_posts_per_page( $query ) {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive( 'editors_pick' ) ) {
			return;
		}

		$query->set( 'posts_per_page', 20 );
	}

	/**
	 * Register the `issue`, `document`, `party_publication`,
	 * `party_document`, and `announcement` post types.
	 *
	 * `issue`, `document`, `party_publication`, and `party_document` all
	 * use has_archive => false: /publications, /library,
	 * /party-publications, and /party-documents are static Pages
	 * (page-publications.php/page-library.php/page-party-publications.php/
	 * page-party-documents.php), so a CPT archive at any of those slugs
	 * would collide with the Page's own rewrite rule.
	 * `issue`/`document` single-item permalinks nest under their parent
	 * taxonomy term via a custom rewrite tag instead (see
	 * register_rewrite_tags()/filter_*_permalink()), and per-term listings
	 * come from the taxonomy archive templates (Phase 3.2);
	 * `party_publication` has no taxonomy (client didn't ask for sub-
	 * categorization here), so its permalinks use the plain
	 * `party-publications/%postname%/` default a `rewrite.slug` alone
	 * already produces — no custom tag/filter needed for it.
	 * `party_document` (added 2026-09-04, Farhad relaying a client
	 * request for اسناد حزب as its own independent section, distinct from
	 * both `document`/`library` and `party_publication`) also carries a
	 * taxonomy (`party_document_category`). Originally kept the same
	 * plain `party-documents/%postname%/` shape as `party_publication` —
	 * the client's initial description of this feature ("they should be
	 * able to add categories inside this one if they need") read as an
	 * optional, self-managed grouping for the admin list only, not a URL
	 * taxonomy structure. Changed 2026-09-25: the client explicitly asked
	 * for the category to appear in the URL too, once subsectioning
	 * shipped — now nests under its category term exactly like
	 * `issue`/`document` do, via the same custom-rewrite-tag pattern (see
	 * register_rewrite_tags()/filter_party_document_permalink()).
	 * `announcement` is registered with a real archive since
	 * /announcements is itself a listing template
	 * (archive-announcement.php), not a static Page.
	 *
	 * No `/fa/` locale prefix — see docs/CHANGELOG.md 2026-08-05.
	 *
	 * @return void
	 */
	public static function register_post_types() {
		register_post_type(
			'issue',
			array(
				'labels'       => array(
					'name'               => __( 'شماره‌های نشریه', 'shola-core' ),
					'singular_name'      => __( 'شمارهٔ نشریه', 'shola-core' ),
					'add_new'            => __( 'افزودن شماره', 'shola-core' ),
					'add_new_item'       => __( 'افزودن شمارهٔ جدید', 'shola-core' ),
					'edit_item'          => __( 'ویرایش شماره', 'shola-core' ),
					'new_item'           => __( 'شمارهٔ جدید', 'shola-core' ),
					'view_item'          => __( 'مشاهدهٔ شماره', 'shola-core' ),
					'search_items'       => __( 'جست‌وجوی شماره‌ها', 'shola-core' ),
					'not_found'          => __( 'شماره‌ای یافت نشد', 'shola-core' ),
					'not_found_in_trash' => __( 'شماره‌ای در زباله‌دان یافت نشد', 'shola-core' ),
					'all_items'          => __( 'همهٔ شماره‌ها', 'shola-core' ),
					'menu_name'          => __( 'شماره‌های نشریه', 'shola-core' ),
				),
				'public'       => true,
				'show_in_rest' => true,
				'has_archive'  => false,
				'menu_icon'    => 'dashicons-media-document',
				/*
				 * 'editor' added 2026-10-01 (spec-audit gap B8) for the
				 * spec's «توضیحات» issue field ("space for a description
				 * about this issue") — a distinct field from 'excerpt'
				 * (چکیده) and shcore_hero_pub_description (the homepage
				 * card's one-sentence blurb), both of which already existed.
				 * Admin-only for now, same as B3's leaflet 'editor' support
				 * — no front-end display spot is specified for it in the
				 * spec, unlike the other two description fields.
				 */
				'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
				'taxonomies'   => array( 'publication' ),
				'rewrite'      => array(
					'slug'       => 'publications/%publication%',
					'with_front' => false,
				),
			)
		);

		register_post_type(
			'document',
			array(
				/*
				 * Labels changed from «سند» (document) to «کتاب» (book)
				 * throughout, 2026-10-01, per Farhad flagging the admin
				 * menu's "همهٔ اسناد"/"افزودن سند جدید" as wrong — this is
				 * کتابخانه (Library), so its items are books, not generic
				 * documents. Changed every label in this array, not just
				 * the two he pointed at, so the admin UI doesn't mix both
				 * words for the same CPT. Front-end copy (templates, not
				 * admin labels) is a separate decision, left untouched.
				 */
				'labels'       => array(
					'name'               => __( 'کتاب‌های کتابخانه', 'shola-core' ),
					'singular_name'      => __( 'کتاب کتابخانه', 'shola-core' ),
					'add_new'            => __( 'افزودن کتاب', 'shola-core' ),
					'add_new_item'       => __( 'افزودن کتاب جدید', 'shola-core' ),
					'edit_item'          => __( 'ویرایش کتاب', 'shola-core' ),
					'new_item'           => __( 'کتاب جدید', 'shola-core' ),
					'view_item'          => __( 'مشاهدهٔ کتاب', 'shola-core' ),
					'search_items'       => __( 'جست‌وجوی کتاب‌ها', 'shola-core' ),
					'not_found'          => __( 'کتابی یافت نشد', 'shola-core' ),
					'not_found_in_trash' => __( 'کتابی در زباله‌دان یافت نشد', 'shola-core' ),
					'all_items'          => __( 'همهٔ کتاب‌ها', 'shola-core' ),
					'menu_name'          => __( 'کتابخانه', 'shola-core' ),
				),
				'public'       => true,
				'show_in_rest' => true,
				'has_archive'  => false,
				'menu_icon'    => 'dashicons-media-text',
				// 'editor' added Phase 4.2 (2026-08-06), building
				// single-document.php: v6's "دربارهٔ این متن" section is
				// 2 paragraphs of real, per-document editorial prose (not
				// a one-line dek — that's post_excerpt, used separately in
				// the hero) — same reasoning already applied to
				// page-about.php's prose: substantive content an editor
				// should write via the block editor, not a code change.
				// Documents seeded before this change simply render that
				// section as absent until an editor fills it in.
				'supports'     => array( 'title', 'thumbnail', 'excerpt', 'editor' ),
				'taxonomies'   => array( 'collection' ),
				'rewrite'      => array(
					'slug'       => 'library/%collection%',
					'with_front' => false,
				),
			)
		);

		/*
		 * انتشارات حزب (party_publication) — the party's own books and
		 * booklets, added 2026-09-02 per Farhad relaying a client
		 * correction: this is a third, genuinely distinct content model
		 * from both `issue` (نشریه — periodical شعله جاوید/جهان برای فتح
		 * numbers, `publication` taxonomy) and `document` (کتابخانه — the
		 * general library of *other* theorists'/authors' works, `collection`
		 * taxonomy, `shcore_author_source` citing who wrote each one). A
		 * homepage section already existed under this exact Persian name
		 * (front-page.php, added 2026-08-12) but was actually built on
		 * `issue` data — confirmed by grepping the whole repo (including
		 * docs/IA-reference/, EXECUTION_PLAN.md) before building this: no
		 * prior IA doc or open-decision note ever described this as its own
		 * content type, so this is new, not a fix to something previously
		 * specified — see docs/CHANGELOG.md for the full record. No
		 * taxonomy for v1 (client didn't ask for sub-categorization here);
		 * add one later if that changes rather than guessing at categories
		 * now.
		 */
		register_post_type(
			'party_publication',
			array(
				'labels'       => array(
					'name'               => __( 'انتشارات حزب', 'shola-core' ),
					'singular_name'      => __( 'اثر حزبی', 'shola-core' ),
					'add_new'            => __( 'افزودن اثر', 'shola-core' ),
					'add_new_item'       => __( 'افزودن اثر جدید', 'shola-core' ),
					'edit_item'          => __( 'ویرایش اثر', 'shola-core' ),
					'new_item'           => __( 'اثر جدید', 'shola-core' ),
					'view_item'          => __( 'مشاهدهٔ اثر', 'shola-core' ),
					'search_items'       => __( 'جست‌وجوی آثار', 'shola-core' ),
					'not_found'          => __( 'اثری یافت نشد', 'shola-core' ),
					'not_found_in_trash' => __( 'اثری در زباله‌دان یافت نشد', 'shola-core' ),
					'all_items'          => __( 'همهٔ آثار', 'shola-core' ),
					'menu_name'          => __( 'انتشارات حزب', 'shola-core' ),
				),
				'public'       => true,
				'show_in_rest' => true,
				'has_archive'  => false,
				'menu_icon'    => 'dashicons-book-alt',
				'supports'     => array( 'title', 'thumbnail', 'excerpt', 'editor' ),
				'rewrite'      => array(
					'slug'       => 'party-publications',
					'with_front' => false,
				),
			)
		);

		/*
		 * اسناد حزب (party_document) — the party's own archive of internal
		 * documents, added 2026-09-04 per Farhad relaying a client
		 * correction: this was previously just one shelf (`اسناد حزب`
		 * term) inside `document`/کتابخانه, but the client clarified it
		 * needs to be a fully independent section, not a public-library
		 * shelf, with its own fields (serial number, language) and a
		 * self-managed category system staff can grow themselves. Existing
		 * content filed under the old `document`/`collection` "اسناد حزب"
		 * shelf is migrated onto this new post type separately (see
		 * Taxonomies::migrate_legacy_party_documents()) — this
		 * registration alone does not move anything.
		 *
		 * `rewrite.slug` changed 2026-09-25, per Farhad relaying the
		 * client's explicit ask: a single document's URL should include
		 * its subsection, the same `{listing}/%taxonomy%/{slug}` pattern
		 * `document`'s own `library/%collection%` already uses below
		 * (`%party_document_category%` registered in
		 * register_rewrite_tags(), filled in per-post by
		 * filter_party_document_permalink()). Unlike `library`/`collection`
		 * sharing one slug (the documented rewrite-rule collision
		 * register_pagination_collision_fixes() exists for), this doesn't
		 * introduce an equivalent collision: the `party_document_category`
		 * taxonomy's own archive lives at the different `party-documents-
		 * category` slug, not `party-documents`.
		 */
		register_post_type(
			'party_document',
			array(
				'labels'       => array(
					'name'               => __( 'اسناد حزب', 'shola-core' ),
					'singular_name'      => __( 'سند حزب', 'shola-core' ),
					'add_new'            => __( 'افزودن سند', 'shola-core' ),
					'add_new_item'       => __( 'افزودن سند جدید', 'shola-core' ),
					'edit_item'          => __( 'ویرایش سند', 'shola-core' ),
					'new_item'           => __( 'سند جدید', 'shola-core' ),
					'view_item'          => __( 'مشاهدهٔ سند', 'shola-core' ),
					'search_items'       => __( 'جست‌وجوی اسناد حزب', 'shola-core' ),
					'not_found'          => __( 'سندی یافت نشد', 'shola-core' ),
					'not_found_in_trash' => __( 'سندی در زباله‌دان یافت نشد', 'shola-core' ),
					'all_items'          => __( 'همهٔ اسناد', 'shola-core' ),
					'menu_name'          => __( 'اسناد حزب', 'shola-core' ),
				),
				'public'       => true,
				'show_in_rest' => true,
				'has_archive'  => false,
				'menu_icon'    => 'dashicons-portfolio',
				'supports'     => array( 'title', 'thumbnail', 'excerpt', 'editor' ),
				'taxonomies'   => array( 'party_document_category' ),
				'rewrite'      => array(
					'slug'       => 'party-documents/%party_document_category%',
					'with_front' => false,
				),
			)
		);

		/*
		 * تراکت (leaflet) — added 2026-09-17, per Farhad relaying a client
		 * request to track propaganda/campaign visual materials (leaflets,
		 * banners, posters for demonstrations/protests) as their own flat,
		 * reverse-chronological stream — not a categorized archive like
		 * `document`/کتابخانه. Modeled directly on `party_publication`
		 * above (no taxonomy, `has_archive => false`, flat rewrite slug) —
		 * the closest existing precedent for "a simple content type with
		 * no sub-categorization." Deliberately no taxonomy: audited this
		 * project's other flat streams before assuming one wasn't needed,
		 * and confirmed nothing in the client's brief implies grouping —
		 * add one later if that changes rather than guessing at categories
		 * now (same reasoning `party_publication`'s own comment already
		 * gives for its own lack of a taxonomy).
		 *
		 * `supports => array( 'title', 'thumbnail' )` only — no excerpt, no
		 * editor. The featured image *is* the content (the leaflet/banner/
		 * poster itself); the optional title field alone serves as a short
		 * caption, per the client's spec. This also keeps the admin
		 * edit-screen down to just a title field + featured-image box —
		 * the simplest possible screen for non-technical uploaders, with
		 * no custom meta box needed to achieve that (WordPress's own
		 * default screen already reduces to this once those two supports
		 * are the only ones declared).
		 *
		 * Ordering is purely chronological by native `post_date`,
		 * descending — no custom numbering/counter meta field exists or is
		 * needed, and staff can backdate an entry's `post_date` via the
		 * standard Publish box if a leaflet is uploaded well after the
		 * protest/demonstration it was made for (confirmed with Farhad,
		 * 2026-09-17 — no new field required for this either).
		 */
		register_post_type(
			'leaflet',
			array(
				'labels'       => array(
					'name'               => __( 'تراکت‌ها', 'shola-core' ),
					'singular_name'      => __( 'تراکت', 'shola-core' ),
					'add_new'            => __( 'افزودن تراکت', 'shola-core' ),
					'add_new_item'       => __( 'افزودن تراکت جدید', 'shola-core' ),
					'edit_item'          => __( 'ویرایش تراکت', 'shola-core' ),
					'new_item'           => __( 'تراکت جدید', 'shola-core' ),
					'view_item'          => __( 'مشاهدهٔ تراکت', 'shola-core' ),
					'search_items'       => __( 'جست‌وجوی تراکت‌ها', 'shola-core' ),
					'not_found'          => __( 'تراکتی یافت نشد', 'shola-core' ),
					'not_found_in_trash' => __( 'تراکتی در زباله‌دان یافت نشد', 'shola-core' ),
					'all_items'          => __( 'همهٔ تراکت‌ها', 'shola-core' ),
					'menu_name'          => __( 'تراکت‌ها', 'shola-core' ),
				),
				'public'       => true,
				'show_in_rest' => true,
				'has_archive'  => false,
				'menu_icon'    => 'dashicons-media-default',
				/*
				 * 'editor' added 2026-10-01 (spec-audit gap B3): the spec
				 * requires a توضیحات (description) field for تراکت, which
				 * this CPT never had — the comment below explaining the
				 * original "image is the content" reasoning predates that
				 * requirement and is now about the title field only, not
				 * about why a description is unneeded.
				 */
				'supports'     => array( 'title', 'editor', 'thumbnail' ),
				'rewrite'      => array(
					'slug'       => 'leaflets',
					'with_front' => false,
				),
			)
		);

		/*
		 * هدر صفحهٔ اصلی (hero_section) — added 2026-09-09, per Farhad
		 * relaying a client request for a second hero layout (headline
		 * article + a side column showing a publication's latest issue),
		 * plus Farhad's own idea for how to avoid rebuilding the hero from
		 * scratch every time the client changes their mind: instead of one
		 * hardcoded hero, editors save any number of hero_section entries
		 * (each just a layout choice + rail-publication choice, never the
		 * headline article itself — that always stays "latest published
		 * post," live, regardless of which entry is active) and flip a
		 * single "active" flag between them. Deliberately not `public`:
		 * this post type has no front-end URL/template of its own, it's
		 * pure admin configuration consumed by front-page.php's hero query
		 * — see Meta_Fields for the active-flag singleton logic and the
		 * admin list-table "Set as active" shortcut.
		 *
		 * Phase 1 of this feature (this registration + the CMS mechanism
		 * only) deliberately does NOT touch front-page.php's existing hero
		 * markup yet, per Farhad's explicit instruction to build the system
		 * standalone first, then migrate the current hero into it and test
		 * layout-by-layout as a separate step.
		 */
		register_post_type(
			'hero_section',
			array(
				'labels'       => array(
					'name'               => __( 'هدر صفحهٔ اصلی', 'shola-core' ),
					'singular_name'      => __( 'نسخهٔ هدر', 'shola-core' ),
					'add_new'            => __( 'افزودن نسخه', 'shola-core' ),
					'add_new_item'       => __( 'افزودن نسخهٔ هدر جدید', 'shola-core' ),
					'edit_item'          => __( 'ویرایش نسخهٔ هدر', 'shola-core' ),
					'new_item'           => __( 'نسخهٔ هدر جدید', 'shola-core' ),
					'view_item'          => __( 'مشاهدهٔ نسخهٔ هدر', 'shola-core' ),
					'search_items'       => __( 'جست‌وجوی نسخه‌های هدر', 'shola-core' ),
					'not_found'          => __( 'نسخه‌ای یافت نشد', 'shola-core' ),
					'not_found_in_trash' => __( 'نسخه‌ای در زباله‌دان یافت نشد', 'shola-core' ),
					'all_items'          => __( 'همهٔ نسخه‌های هدر', 'shola-core' ),
					'menu_name'          => __( 'هدر صفحهٔ اصلی', 'shola-core' ),
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => true,
				'show_in_rest' => true,
				'has_archive'  => false,
				'menu_icon'    => 'dashicons-align-pull-right',
				'supports'     => array( 'title' ),
				'rewrite'      => false,
				'capabilities' => self::site_design_capabilities(),
				'map_meta_cap' => false,
			)
		);

		/*
		 * هدر و ناوبری سایت (masthead_section) — added 2026-09-14, per
		 * Farhad's request: an editor may ask for the sitewide header
		 * (logo/nameplate, top nav links, search, hamburger menu — the
		 * `<header class="masthead">` in header.php, shown on every page,
		 * not just the homepage) to be redesigned later (e.g. once the
		 * client sends a real logo), and code deploys shouldn't be the
		 * only way to switch between an old and new header design.
		 *
		 * Same mechanism as hero_section (multiple saved versions, one
		 * "active" flag, a layout picker inside each version) — see that
		 * CPT's own docblock above for the reasoning; not duplicated here.
		 * Deliberately a separate CPT from hero_section, not a shared one:
		 * hero_section controls the homepage's own lead-article hero,
		 * this controls the sitewide header that appears above it (and
		 * every other page) — different template, different scope, and
		 * their Persian labels need to read as clearly different things
		 * in the admin menu, not two entries both called "هدر".
		 *
		 * This first pass (Phase 26) only wires up the mechanism itself:
		 * one layout option, `default`, reproducing today's existing
		 * header exactly — see header.php. No visual change yet; a real
		 * second layout (with the client's logo) is a separate, later
		 * step once Farhad provides it.
		 */
		register_post_type(
			'masthead_section',
			array(
				'labels'       => array(
					'name'               => __( 'هدر و ناوبری سایت', 'shola-core' ),
					'singular_name'      => __( 'نسخهٔ هدر سایت', 'shola-core' ),
					'add_new'            => __( 'افزودن نسخه', 'shola-core' ),
					'add_new_item'       => __( 'افزودن نسخهٔ هدر سایت جدید', 'shola-core' ),
					'edit_item'          => __( 'ویرایش نسخهٔ هدر سایت', 'shola-core' ),
					'new_item'           => __( 'نسخهٔ هدر سایت جدید', 'shola-core' ),
					'view_item'          => __( 'مشاهدهٔ نسخهٔ هدر سایت', 'shola-core' ),
					'search_items'       => __( 'جست‌وجوی نسخه‌های هدر سایت', 'shola-core' ),
					'not_found'          => __( 'نسخه‌ای یافت نشد', 'shola-core' ),
					'not_found_in_trash' => __( 'نسخه‌ای در زباله‌دان یافت نشد', 'shola-core' ),
					'all_items'          => __( 'همهٔ نسخه‌های هدر سایت', 'shola-core' ),
					'menu_name'          => __( 'هدر و ناوبری سایت', 'shola-core' ),
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => true,
				'show_in_rest' => true,
				'has_archive'  => false,
				'menu_icon'    => 'dashicons-menu-alt',
				'supports'     => array( 'title' ),
				'rewrite'      => false,
				'capabilities' => self::site_design_capabilities(),
				'map_meta_cap' => false,
			)
		);

		register_post_type(
			'announcement',
			array(
				'labels'       => array(
					'name'               => __( 'اطلاعیه‌ها', 'shola-core' ),
					'singular_name'      => __( 'اطلاعیه', 'shola-core' ),
					'add_new'            => __( 'افزودن اطلاعیه', 'shola-core' ),
					'add_new_item'       => __( 'افزودن اطلاعیهٔ جدید', 'shola-core' ),
					'edit_item'          => __( 'ویرایش اطلاعیه', 'shola-core' ),
					'new_item'           => __( 'اطلاعیهٔ جدید', 'shola-core' ),
					'view_item'          => __( 'مشاهدهٔ اطلاعیه', 'shola-core' ),
					'search_items'       => __( 'جست‌وجوی اطلاعیه‌ها', 'shola-core' ),
					'not_found'          => __( 'اطلاعیه‌ای یافت نشد', 'shola-core' ),
					'not_found_in_trash' => __( 'اطلاعیه‌ای در زباله‌دان یافت نشد', 'shola-core' ),
					'all_items'          => __( 'همهٔ اطلاعیه‌ها', 'shola-core' ),
					'menu_name'          => __( 'اطلاعیه‌ها', 'shola-core' ),
				),
				'public'       => true,
				'show_in_rest' => true,
				'has_archive'  => 'announcements',
				'menu_icon'    => 'dashicons-megaphone',
				'supports'     => array( 'title', 'editor' ),
				'rewrite'      => array(
					'slug'       => 'announcements',
					'with_front' => false,
				),
			)
		);

		/*
		 * گزیده‌ها (editors_pick, labeled "Editor's Picks" in English) —
		 * added 2026-10-01, per Farhad relaying the client's explicit
		 * request after reviewing the homepage live: the پربازدیدترین
		 * (Most Viewed, analytics-ranked) column under اطلاعیه‌ها is being
		 * replaced there by a committee-curated "گزیده‌ها" column instead.
		 * View_Counter and the Most Viewed mechanism are NOT being removed
		 * — Farhad was explicit that single.php's article-sidebar Most
		 * Viewed panel and taxonomy-topic.php's پرخواننده‌ترین sort tab
		 * must keep working exactly as before; only front-page.php's one
		 * homepage slot changes what it shows.
		 *
		 * Deliberately a brand-new, independent CPT — not a revival of the
		 * old `shcore_is_selected` flag, which was renamed in place to
		 * ترجمه (translation) on 2026-09-27 and stays exactly as-is per
		 * Farhad's explicit instruction not to touch ترجمه in this round.
		 * گزیده‌ها needed its own real taxonomy ("category... that has all
		 * the standard properties of the WordPress CMS" — Farhad's words),
		 * which a postmeta flag on `post` could never have provided
		 * without conflating two unrelated things under one taxonomy.
		 *
		 * `supports` matches a normal WP article: title, body, author,
		 * featured image, excerpt — "same as the articles but independent"
		 * (Farhad's words), at the level of standard WP fields, not
		 * articles' own custom meta (shcore_subtitle, shcore_byline, etc.),
		 * none of which this new, simpler content type inherits.
		 *
		 * `single.php` (the existing article template) is reused for this
		 * CPT's single view per Farhad's explicit instruction, rather than
		 * a new single-editors_pick.php — see that file's own updated
		 * breadcrumb logic for the one small adjustment this required.
		 * has_archive => 'editors-picks' gives it a real, paginated archive
		 * page (archive-editors_pick.php, new file) the same way
		 * `announcement` already has one just above.
		 */
		register_post_type(
			'editors_pick',
			array(
				'labels'       => array(
					'name'               => __( 'گزیده‌ها', 'shola-core' ),
					'singular_name'      => __( 'گزیده', 'shola-core' ),
					'add_new'            => __( 'افزودن گزیده', 'shola-core' ),
					'add_new_item'       => __( 'افزودن گزیدهٔ جدید', 'shola-core' ),
					'edit_item'          => __( 'ویرایش گزیده', 'shola-core' ),
					'new_item'           => __( 'گزیدهٔ جدید', 'shola-core' ),
					'view_item'          => __( 'مشاهدهٔ گزیده', 'shola-core' ),
					'search_items'       => __( 'جست‌وجوی گزیده‌ها', 'shola-core' ),
					'not_found'          => __( 'گزیده‌ای یافت نشد', 'shola-core' ),
					'not_found_in_trash' => __( 'گزیده‌ای در زباله‌دان یافت نشد', 'shola-core' ),
					'all_items'          => __( 'همهٔ گزیده‌ها', 'shola-core' ),
					'menu_name'          => __( 'گزیده‌ها', 'shola-core' ),
				),
				'public'       => true,
				'show_in_rest' => true,
				'has_archive'  => 'editors-picks',
				'menu_icon'    => 'dashicons-star-filled',
				'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt', 'author' ),
				'taxonomies'   => array( 'editors_pick_category' ),
				'rewrite'      => array(
					'slug'       => 'editors-picks',
					'with_front' => false,
				),
			)
		);
	}

	/**
	 * Register the %publication%/%collection% permalink placeholders used
	 * by issue/document's rewrite slugs above.
	 *
	 * @return void
	 */
	public static function register_rewrite_tags() {
		add_rewrite_tag( '%publication%', '([^/]+)' );
		add_rewrite_tag( '%collection%', '([^/]+)' );
		add_rewrite_tag( '%party_document_category%', '([^/]+)' );
	}

	/**
	 * One-time rewrite-rules flush for the 2026-09-25 party_document
	 * permalink structure change (`party-documents` ->
	 * `party-documents/%party_document_category%`). WordPress only
	 * regenerates its rewrite rules on plugin activation or a manual
	 * Settings -> Permalinks visit — neither happens on a code-only zip
	 * redeploy to an already-active plugin, so without this, every
	 * existing/new اسناد حزب single-post link would 404 until someone
	 * happened to re-save permalinks by hand. Same self-healing
	 * admin_init + persisted-flag pattern as every other one-time fix in
	 * this plugin (see Taxonomies::seed_publication_periods() for the
	 * original precedent).
	 *
	 * @return void
	 */
	public static function maybe_flush_rewrite_rules_for_party_document() {
		if ( get_option( 'shcore_party_document_permalink_flushed' ) ) {
			return;
		}
		flush_rewrite_rules();
		update_option( 'shcore_party_document_permalink_flushed', 1 );
	}

	/**
	 * One-time rewrite-rules flush for the new 2026-10-01 `editors_pick`
	 * CPT (and its `editors_pick_category` taxonomy) — same reasoning as
	 * maybe_flush_rewrite_rules_for_party_document() just above: this
	 * ships as a code-only redeploy to an already-active plugin, which
	 * never re-fires the activation hook that would otherwise register
	 * /editors-picks/'s rewrite rules, so without this every گزیده‌ها
	 * single-post link and the archive page itself would 404.
	 *
	 * @return void
	 */
	public static function maybe_flush_rewrite_rules_for_editors_pick() {
		if ( get_option( 'shcore_editors_pick_permalink_flushed' ) ) {
			return;
		}
		flush_rewrite_rules();
		update_option( 'shcore_editors_pick_permalink_flushed', 1 );
	}

	/**
	 * Rebuilds the rewrite rules once per plugin version, so uploading new
	 * files is enough and nobody has to re-save Settings → Permalinks.
	 *
	 * @return void
	 */
	public static function maybe_flush_rewrite_rules_for_new_version() {
		if ( SHCORE_VERSION === get_option( 'shcore_rewrite_rules_version' ) ) {
			return;
		}
		flush_rewrite_rules();
		update_option( 'shcore_rewrite_rules_version', SHCORE_VERSION );
	}

	/**
	 * Fix a rewrite-rule collision found 2026-09-10 (Farhad reported page
	 * 2/3 of several listings 404ing): `issue` and `document` are
	 * registered with a rewrite slug that is a shared URL prefix with a
	 * sibling taxonomy archive (`publications/%publication%` vs. the
	 * `publication` taxonomy's own `publications` slug; `library/%collection%`
	 * vs. the `collection` taxonomy's `library` slug), and `party_publication`/
	 * `party_document` use a slug identical to their own listing Page's slug
	 * (`party-publications`, `party-documents`). WordPress generates each
	 * CPT's single-post rewrite rule generically (e.g.
	 * `publications/([^/]+)/([^/]+)(?:/([0-9]+))?/?$`), and that rule is
	 * checked before the taxonomy/page's own pagination rule — so
	 * `.../page/2/` gets misparsed as a single-post lookup for a post
	 * literally named "page", which genuinely doesn't exist, and 404s
	 * before either the page/taxonomy template or the `pre_handle_404`
	 * filter (see inc/setup.php) ever gets a chance to run.
	 *
	 * Fix: register the exact `.../page/N/` pagination path for each
	 * affected page/taxonomy as its own rule, added to the 'top' of the
	 * rewrite rules so it's checked before the colliding CPT rule.
	 *
	 * @return void
	 */
	public static function register_pagination_collision_fixes() {
		add_rewrite_rule(
			'^party-publications/page/([0-9]+)/?$',
			'index.php?pagename=party-publications&paged=$matches[1]',
			'top'
		);
		add_rewrite_rule(
			'^party-documents/page/([0-9]+)/?$',
			'index.php?pagename=party-documents&paged=$matches[1]',
			'top'
		);
		add_rewrite_rule(
			'^publications/([^/]+)/page/([0-9]+)/?$',
			'index.php?publication=$matches[1]&paged=$matches[2]',
			'top'
		);
		add_rewrite_rule(
			'^library/([^/]+)/page/([0-9]+)/?$',
			'index.php?collection=$matches[1]&paged=$matches[2]',
			'top'
		);
		add_rewrite_rule(
			'^leaflets/page/([0-9]+)/?$',
			'index.php?pagename=leaflets&paged=$matches[1]',
			'top'
		);
		// The menus' "search the archive" link; core only serves /search/<term>/.
		add_rewrite_rule( '^search/?$', 'index.php?s=', 'top' );
	}

	/**
	 * Replace the %publication% placeholder with the issue's actual
	 * publication term slug.
	 *
	 * @param string   $link Post permalink.
	 * @param \WP_Post $post Post object.
	 * @return string
	 */
	public static function filter_issue_permalink( $link, $post ) {
		if ( 'issue' !== $post->post_type || false === strpos( $link, '%publication%' ) ) {
			return $link;
		}

		$terms = get_the_terms( $post, 'publication' );
		$term  = ( $terms && ! is_wp_error( $terms ) ) ? array_shift( $terms ) : false;
		$slug  = Category_Manager::get_permalink_term_slug( $term, $post->ID, 'بدون-نشریه' );

		return str_replace( '%publication%', $slug, $link );
	}

	/**
	 * Replace the %collection% placeholder with the document's actual
	 * collection term slug.
	 *
	 * @param string   $link Post permalink.
	 * @param \WP_Post $post Post object.
	 * @return string
	 */
	public static function filter_document_permalink( $link, $post ) {
		if ( 'document' !== $post->post_type || false === strpos( $link, '%collection%' ) ) {
			return $link;
		}

		$terms = get_the_terms( $post, 'collection' );
		$term  = ( $terms && ! is_wp_error( $terms ) ) ? array_shift( $terms ) : false;
		$slug  = Category_Manager::get_permalink_term_slug( $term, $post->ID, 'بدون-مجموعه' );

		return str_replace( '%collection%', $slug, $link );
	}

	/**
	 * Replace the %party_document_category% placeholder with the
	 * document's actual category term slug — added 2026-09-25, same
	 * pattern as filter_document_permalink() above. A document can carry
	 * more than one `party_document_category` term (unlike `publication`,
	 * this taxonomy isn't enforced single-select); the first term
	 * (WordPress's own default ordering) wins for the URL, same as
	 * filter_document_permalink()/filter_issue_permalink() already do for
	 * their own taxonomies. A document with no category at all (a real,
	 * ordinary state — see Category_Manager::NO_UNCATEGORIZED_FALLBACK)
	 * falls back to a literal "بدون-دسته" URL segment, mirroring
	 * filter_document_permalink()'s own "بدون-مجموعه" fallback exactly.
	 *
	 * @param string   $link Post permalink.
	 * @param \WP_Post $post Post object.
	 * @return string
	 */
	public static function filter_party_document_permalink( $link, $post ) {
		if ( 'party_document' !== $post->post_type || false === strpos( $link, '%party_document_category%' ) ) {
			return $link;
		}

		$terms = get_the_terms( $post, 'party_document_category' );
		$term  = ( $terms && ! is_wp_error( $terms ) ) ? array_shift( $terms ) : false;
		$slug  = Category_Manager::get_permalink_term_slug( $term, $post->ID, 'بدون-دسته' );

		return str_replace( '%party_document_category%', $slug, $link );
	}

	/**
	 * Homepage headers and the site's top bar change the whole site, so
	 * only roles that manage its appearance (Administrator, Editor) may.
	 *
	 * @return string[]
	 */
	private static function site_design_capabilities() {
		return array_fill_keys(
			array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'create_posts', 'delete_posts', 'delete_others_posts', 'delete_published_posts', 'delete_private_posts', 'edit_published_posts', 'edit_private_posts' ),
			'edit_theme_options'
		);
	}
}

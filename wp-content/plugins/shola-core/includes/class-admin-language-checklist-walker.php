<?php
/**
 * Classic term-checklist walker that displays a term's English label
 * instead of its Persian name, while the current editor's admin-language
 * preference is English. Used only for the one managed taxonomy that
 * still renders through the classic checklist instead of the block
 * editor's own REST panel — see Category_Manager::use_admin_language_checklist_walker().
 *
 * @package SholaCore
 */

namespace SholaCore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Swaps $category->name for its shcore_term_name_en meta (when set)
 * before handing off to WordPress core's own rendering — same fallback
 * rule as the REST filter: no English label yet means the Persian name
 * still shows, never a blank.
 */
class Admin_Language_Checklist_Walker extends \Walker_Category_Checklist {

	/**
	 * @param string   $output   Passed by reference; appended to by the parent.
	 * @param \WP_Term $category Term being rendered.
	 * @param int      $depth    Depth in the term tree.
	 * @param array    $args     Walker args.
	 * @param int      $id       Term ID (unused — kept for signature match).
	 * @return void
	 */
	public function start_el( &$output, $category, $depth = 0, $args = array(), $id = 0 ) {
		if ( 'en' === Language::get_admin_language() ) {
			$name_en = get_term_meta( $category->term_id, 'shcore_term_name_en', true );
			if ( '' !== $name_en ) {
				$category->name = $name_en;
			}
		}
		parent::start_el( $output, $category, $depth, $args, $id );
	}
}

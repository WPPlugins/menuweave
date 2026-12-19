<?php
/**
 * Reads the nested menu from a menu item's CSS classes.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A CSS class of nested-menu-73 or nested-menu-products.
 *
 * Some themes and menu plugins replace the menu editor walker, which drops the
 * custom dropdown. CSS Classes is a core field that is always rendered.
 *
 * @since 1.1.0
 */
final class Nested_Menus_Class_Source implements Nested_Menus_Menu_Source {

	/**
	 * Matches nested-menu-<id-or-slug>.
	 *
	 * @since 1.1.0
	 * @var string
	 */
	const PATTERN = '/^nested-menu-(.+)$/';

	/**
	 * Returns the menu identifiers found on a menu item.
	 *
	 * Every matching class is returned rather than only the first, so that a
	 * mistyped or deleted menu falls through to the next candidate.
	 *
	 * @since 2.0.0
	 *
	 * @param WP_Post $item Menu item.
	 * @return array Menu IDs or slugs in priority order, empty array if none.
	 */
	public function get_candidates( $item ) {
		$candidates = array();

		if ( empty( $item->classes ) ) {
			return $candidates;
		}

		foreach ( (array) $item->classes as $class ) {
			if ( ! is_string( $class ) ) {
				continue;
			}

			if ( preg_match( self::PATTERN, trim( $class ), $matches ) ) {
				$candidates[] = $matches[1];
			}
		}

		return $candidates;
	}
}

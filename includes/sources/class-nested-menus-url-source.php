<?php
/**
 * Reads the nested menu from a menu item's URL field.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A URL of #73, #menu-73 or #nested-menu-73.
 *
 * Lowest priority source, for menu editors where neither the dropdown nor the
 * CSS Classes field is available. URL is the one field every editor renders.
 *
 * @since 1.1.0
 */
final class Nested_Menus_Url_Source implements Nested_Menus_Menu_Source {

	/**
	 * Matches #menu-<id-or-slug> and #nested-menu-<id-or-slug>.
	 *
	 * @since 1.1.0
	 * @var string
	 */
	const PREFIXED_PATTERN = '/^#(?:nested-menu|menu)-(.+)$/';

	/**
	 * Matches a bare #<id>.
	 *
	 * Only digits are accepted. wp_get_nav_menu_object() also matches a menu by
	 * slug and by name, so accepting a bare word here would turn an ordinary
	 * anchor such as #contact into a nested menu whenever a menu happened to
	 * share that name.
	 *
	 * @since 2.0.1
	 * @var string
	 */
	const NUMERIC_PATTERN = '/^#([0-9]+)$/';

	/**
	 * Returns the menu identifiers found on a menu item.
	 *
	 * @since 1.1.0
	 *
	 * @param WP_Post $item Menu item.
	 * @return array Menu IDs or slugs in priority order, empty array if none.
	 */
	public function get_candidates( $item ) {
		$url = isset( $item->url ) && is_string( $item->url ) ? trim( $item->url ) : '';

		if ( '' === $url ) {
			return array();
		}

		if ( preg_match( self::PREFIXED_PATTERN, $url, $matches ) ) {
			return array( $matches[1] );
		}

		if ( preg_match( self::NUMERIC_PATTERN, $url, $matches ) ) {
			return array( $matches[1] );
		}

		return array();
	}
}

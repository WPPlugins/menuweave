<?php
/**
 * Contract for reading nav menus.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read access to the site's nav menus.
 *
 * @since 2.0.0
 */
interface Nested_Menus_Menu_Repository {

	/**
	 * Resolves a menu ID or slug to a nav menu term ID.
	 *
	 * @since 2.0.0
	 *
	 * @param string|int $identifier Menu ID or slug.
	 * @return int Term ID, or 0 when no such menu exists.
	 */
	public function find_menu_id( $identifier );

	/**
	 * Returns the items of a menu.
	 *
	 * @since 2.0.0
	 *
	 * @param int $menu_id Menu term ID.
	 * @return array Menu items. Empty array when the menu is empty or missing.
	 */
	public function get_items( $menu_id );

	/**
	 * Returns every nav menu registered on the site.
	 *
	 * @since 2.0.0
	 *
	 * @return array Array of WP_Term objects.
	 */
	public function get_menus();
}

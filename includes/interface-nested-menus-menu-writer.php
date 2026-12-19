<?php
/**
 * Contract for creating nav menus and their items.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Write access to the site's nav menus.
 *
 * Kept separate from Nested_Menus_Menu_Repository so the read-only services
 * cannot create anything.
 *
 * @since 2.1.0
 */
interface Nested_Menus_Menu_Writer {

	/**
	 * Creates an empty nav menu.
	 *
	 * @since 2.1.0
	 *
	 * @param string $name Menu name.
	 * @return int Term ID of the new menu, or 0 when it could not be created.
	 */
	public function create_menu( $name );

	/**
	 * Adds an item to a menu.
	 *
	 * @since 2.1.0
	 *
	 * @param int   $menu_id Menu term ID.
	 * @param array $args    Arguments for wp_update_nav_menu_item().
	 * @return int|WP_Error Post ID of the new item, 0 when it could not be
	 *                      created, or the error that stopped it.
	 */
	public function create_item( $menu_id, array $args );

	/**
	 * Recounts the items in a menu.
	 *
	 * @since 2.1.1
	 *
	 * @param int $menu_id Menu term ID.
	 * @return void
	 */
	public function recount_menu( $menu_id );

	/**
	 * Deletes a menu item for good.
	 *
	 * @since 2.2.0
	 *
	 * @param int $item_id Menu item post ID.
	 * @return bool True when the item is gone.
	 */
	public function delete_item( $item_id );

	/**
	 * Attaches a menu item to a different parent.
	 *
	 * @since 2.2.0
	 *
	 * @param int $item_id   Menu item post ID.
	 * @param int $parent_id Menu item post ID of the new parent, 0 for top level.
	 * @return void
	 */
	public function set_item_parent( $item_id, $parent_id );
}

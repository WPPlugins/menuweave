<?php
/**
 * Nav menu writes backed by the WordPress menu API.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Wraps the core nav menu write functions and normalises their return values.
 *
 * Core returns a WP_Error or an ID depending on the failure, so the results are
 * reduced to a term or post ID here rather than in every caller.
 *
 * @since 2.1.0
 */
final class Nested_Menus_Wp_Menu_Writer implements Nested_Menus_Menu_Writer {

	/**
	 * Creates an empty nav menu.
	 *
	 * @since 2.1.0
	 *
	 * @param string $name Menu name.
	 * @return int Term ID of the new menu, or 0 when it could not be created.
	 */
	public function create_menu( $name ) {
		/*
		 * wp_insert_term(), which this ends up calling, unslashes the name it
		 * is given, because the menu editor hands it a name straight out of
		 * $_POST. The name here has already been unslashed, so it is slashed
		 * again to survive that; without it a menu named O\Brien loses the
		 * backslash.
		 */
		$menu_id = wp_create_nav_menu( wp_slash( $name ) );

		return is_wp_error( $menu_id ) ? 0 : (int) $menu_id;
	}

	/**
	 * Adds an item to a menu.
	 *
	 * @since 2.1.0
	 *
	 * @param int   $menu_id Menu term ID.
	 * @param array $args    Arguments for wp_update_nav_menu_item().
	 * @return int|WP_Error Post ID of the new item, 0 when it could not be
	 *                      created, or the error core reported.
	 */
	public function create_item( $menu_id, array $args ) {
		$item_id = wp_update_nav_menu_item( (int) $menu_id, 0, $args );

		return is_wp_error( $item_id ) ? $item_id : (int) $item_id;
	}

	/**
	 * Recounts the items in a menu.
	 *
	 * Copying defers term counting, and a request killed by a host timeout
	 * never reaches the flush that would have written the count back, which
	 * leaves a menu full of items reporting that it holds none. Counting the
	 * menu again once the copy is finished repairs that without depending on
	 * every earlier request having ended cleanly.
	 *
	 * @since 2.1.1
	 *
	 * @param int $menu_id Menu term ID.
	 * @return void
	 */
	public function recount_menu( $menu_id ) {
		$menu = wp_get_nav_menu_object( (int) $menu_id );

		if ( ! $menu instanceof WP_Term ) {
			return;
		}

		wp_update_term_count_now( array( (int) $menu->term_taxonomy_id ), 'nav_menu' );
	}

	/**
	 * Deletes a menu item for good.
	 *
	 * Forced, because that is what the menu editor does. nav_menu_item has no
	 * trash of its own to browse, so an item left in it would be invisible and
	 * still counted against the menu.
	 *
	 * @since 2.2.0
	 *
	 * @param int $item_id Menu item post ID.
	 * @return bool True when the item is gone.
	 */
	public function delete_item( $item_id ) {
		return false !== wp_delete_post( (int) $item_id, true );
	}

	/**
	 * Attaches a menu item to a different parent.
	 *
	 * Core stores the parent as post meta, as a string, and reads it back with
	 * the same expectation, so it is written in the form core writes it.
	 *
	 * @since 2.2.0
	 *
	 * @param int $item_id   Menu item post ID.
	 * @param int $parent_id Menu item post ID of the new parent, 0 for top level.
	 * @return void
	 */
	public function set_item_parent( $item_id, $parent_id ) {
		update_post_meta( (int) $item_id, '_menu_item_menu_item_parent', strval( (int) $parent_id ) );
	}
}

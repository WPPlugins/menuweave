<?php
/**
 * Storage for the nested menu chosen from the dropdown.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and writes the plugin's menu item meta.
 *
 * @since 2.0.0
 */
final class Nested_Menus_Item_Meta {

	/**
	 * Post meta key holding the nested menu term ID.
	 *
	 * Keep in sync with the key hardcoded in uninstall.php, which does not load
	 * the plugin.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const META_KEY = '_nstm_nested_menu_id';

	/**
	 * Returns the nested menu stored against a menu item.
	 *
	 * @since 2.0.0
	 *
	 * @param int $item_id Menu item post ID.
	 * @return int Menu term ID, or 0 when none is stored.
	 */
	public function get( $item_id ) {
		return (int) get_post_meta( (int) $item_id, self::META_KEY, true );
	}

	/**
	 * Stores the nested menu for a menu item, or clears it when none is given.
	 *
	 * @since 2.0.0
	 *
	 * @param int $item_id Menu item post ID.
	 * @param int $menu_id Menu term ID. Pass 0 to clear the value.
	 * @return void
	 */
	public function save( $item_id, $menu_id ) {
		$menu_id = (int) $menu_id;

		if ( $menu_id < 1 ) {
			$this->delete( $item_id );
			return;
		}

		update_post_meta( (int) $item_id, self::META_KEY, $menu_id );
	}

	/**
	 * Removes the stored nested menu from a menu item.
	 *
	 * @since 2.0.0
	 *
	 * @param int $item_id Menu item post ID.
	 * @return void
	 */
	public function delete( $item_id ) {
		delete_post_meta( (int) $item_id, self::META_KEY );
	}
}

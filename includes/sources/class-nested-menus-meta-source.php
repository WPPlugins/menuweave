<?php
/**
 * Reads the nested menu chosen from the admin dropdown.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The dropdown in Appearance > Menus, stored as post meta.
 *
 * Highest priority source. An explicit choice in the editor takes precedence
 * over anything entered in the CSS Classes or URL fields.
 *
 * @since 1.0.0
 */
final class Nested_Menus_Meta_Source implements Nested_Menus_Menu_Source {

	/**
	 * Meta storage.
	 *
	 * @since 2.0.0
	 * @var Nested_Menus_Item_Meta
	 */
	private $meta;

	/**
	 * Constructor.
	 *
	 * @since 2.0.0
	 *
	 * @param Nested_Menus_Item_Meta $meta Meta storage.
	 */
	public function __construct( Nested_Menus_Item_Meta $meta ) {
		$this->meta = $meta;
	}

	/**
	 * Returns the menu identifiers found on a menu item.
	 *
	 * @since 2.0.0
	 *
	 * @param WP_Post $item Menu item.
	 * @return array Menu IDs or slugs in priority order, empty array if none.
	 */
	public function get_candidates( $item ) {
		if ( empty( $item->ID ) ) {
			return array();
		}

		$menu_id = $this->meta->get( $item->ID );

		return $menu_id > 0 ? array( $menu_id ) : array();
	}
}

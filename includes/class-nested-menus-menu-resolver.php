<?php
/**
 * Determines which menu a menu item takes its sub-items from.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Asks each source in turn until one names a menu that exists.
 *
 * @since 2.0.0
 */
final class Nested_Menus_Menu_Resolver {

	/**
	 * Sources in priority order.
	 *
	 * @since 2.0.0
	 * @var Nested_Menus_Menu_Source[]
	 */
	private $sources;

	/**
	 * Menu reads.
	 *
	 * @since 2.0.0
	 * @var Nested_Menus_Menu_Repository
	 */
	private $menus;

	/**
	 * Constructor.
	 *
	 * @since 2.0.0
	 *
	 * @param Nested_Menus_Menu_Source[]   $sources Sources, highest priority first.
	 * @param Nested_Menus_Menu_Repository $menus   Menu reads.
	 */
	public function __construct( array $sources, Nested_Menus_Menu_Repository $menus ) {
		$this->sources = $sources;
		$this->menus   = $menus;
	}

	/**
	 * Returns the nested menu ID for a menu item.
	 *
	 * A candidate that no longer resolves, such as a deleted menu or a mistyped
	 * slug, falls through to the next candidate rather than ending the search,
	 * so a stale value cannot mask a working one.
	 *
	 * @since 2.0.0
	 *
	 * @param WP_Post $item Menu item.
	 * @return int Menu term ID, or 0 when the item has no nested menu.
	 */
	public function resolve( $item ) {
		foreach ( $this->sources as $source ) {
			foreach ( $source->get_candidates( $item ) as $candidate ) {
				$menu_id = $this->menus->find_menu_id( $candidate );

				if ( $menu_id > 0 ) {
					return $menu_id;
				}
			}
		}

		return 0;
	}
}

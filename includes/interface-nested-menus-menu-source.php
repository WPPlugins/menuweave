<?php
/**
 * Contract for the places a nested menu can be configured.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One way of specifying which menu to nest.
 *
 * A source reports what was entered and nothing more. Confirming that the menu
 * exists is the repository's job.
 *
 * @since 2.0.0
 */
interface Nested_Menus_Menu_Source {

	/**
	 * Returns the menu identifiers found on a menu item.
	 *
	 * Menu items are not type hinted, because other plugins may place plain
	 * objects in the menu item array and a hint would turn that into a fatal
	 * error rather than an ignored item.
	 *
	 * @since 2.0.0
	 *
	 * @param WP_Post $item Menu item.
	 * @return array Menu IDs or slugs in priority order, empty array if none.
	 */
	public function get_candidates( $item );
}

<?php
/**
 * Contract for deciding how much a single request may copy.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * How much work is left in the current request.
 *
 * @since 2.1.0
 */
interface Nested_Menus_Copy_Budget {

	/**
	 * Determines whether there is room to copy another item.
	 *
	 * @since 2.1.0
	 *
	 * @return bool True while the request may keep going.
	 */
	public function has_time_left();
}

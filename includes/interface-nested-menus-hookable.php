<?php
/**
 * Contract for services that register their own WordPress hooks.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A service that registers its own hooks.
 *
 * @since 2.0.0
 */
interface Nested_Menus_Hookable {

	/**
	 * Registers this service's callbacks with WordPress.
	 *
	 * @since 2.0.0
	 *
	 * @return void
	 */
	public function register_hooks();
}

<?php
/**
 * Determines whether the current request should show expanded menus.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Separates requests that render a menu from requests that edit one.
 *
 * The menu editor and the REST API must receive menus exactly as stored, or
 * saving a menu would write the injected items back into the database.
 *
 * @since 2.0.0
 */
final class Nested_Menus_Request_Context {

	/**
	 * Admin-ajax actions that must see menus exactly as stored.
	 *
	 * Requests to admin-ajax.php also serve the front end, so only these
	 * actions are treated as editor traffic. Everything else is left expanded, which keeps
	 * theme and mega menu loaders working.
	 *
	 * The plugin's own bulk actions are listed for the same reason as core's,
	 * and for a sharper one. They have to see the menu that was saved, not the
	 * expanded menu a visitor sees: an expanded menu carries items belonging to
	 * the menus nested inside it, and an operation that took those for its own
	 * would copy items twice over, or delete items out of a menu nobody named.
	 *
	 * Every bulk endpoint belongs here. Leaving one off does not fail loudly;
	 * it silently widens what that endpoint is working on.
	 *
	 * @since 2.0.1
	 * @var string[]
	 */
	const EDITOR_AJAX_ACTIONS = array(
		'add-menu-item',
		'menu-get-metabox',
		'menu-locations-save',
		'menu-quick-search',
		'nstm_duplicate_start',
		'nstm_duplicate_step',
		'nstm_delete_start',
		'nstm_delete_step',
		'nstm_menu_items',
	);

	/**
	 * Determines whether menus may be expanded on this request.
	 *
	 * @since 2.0.0
	 *
	 * @return bool True if menus may be expanded.
	 */
	public function allows_expansion() {
		return ! $this->is_menu_editor_request() && ! $this->is_rest_request();
	}

	/**
	 * Determines whether this is the menu editor, including its AJAX calls.
	 *
	 * @since 2.0.0
	 *
	 * @return bool True if the request belongs to the menu editor.
	 */
	private function is_menu_editor_request() {
		if ( ! is_admin() ) {
			return false;
		}

		if ( ! wp_doing_ajax() ) {
			return true;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only routing check, nothing is written.
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';

		return in_array( $action, self::EDITOR_AJAX_ACTIONS, true );
	}

	/**
	 * Determines whether this is a REST API request.
	 *
	 * @since 2.0.0
	 *
	 * @return bool True if the request is served by the REST API.
	 */
	private function is_rest_request() {
		return defined( 'REST_REQUEST' ) && REST_REQUEST;
	}
}

<?php
/**
 * Nav menu reads backed by the WordPress menu API.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Wraps the core nav menu functions and normalises their return values.
 *
 * Core returns false, a WP_Error or an object depending on the call, so the
 * results are reduced to a term ID or an array here rather than in every caller.
 *
 * Answers are remembered for the length of the request. The menu editor asks
 * for the list of menus once per menu item in order to draw a dropdown, which
 * on a menu of several hundred items is several hundred identical term
 * queries; the front end asks for the same nested menu once per item it is
 * attached to. Both become one query each. The memory is dropped whenever
 * WordPress reports a menu or a menu item changing, so nothing can be answered
 * from a picture of the menu taken before a write.
 *
 * @since 2.0.0
 */
final class Nested_Menus_Wp_Menu_Repository implements Nested_Menus_Menu_Repository, Nested_Menus_Hookable {

	/**
	 * Request checks, used to decide whether items may be remembered.
	 *
	 * @since 2.2.1
	 * @var Nested_Menus_Request_Context
	 */
	private $context;

	/**
	 * Menu term ID to that menu's items.
	 *
	 * @since 2.2.1
	 * @var array
	 */
	private $items = array();

	/**
	 * Every menu on the site, once it has been asked for.
	 *
	 * @since 2.2.1
	 * @var array|null
	 */
	private $menus = null;

	/**
	 * Identifier as given to the menu term ID it resolved to.
	 *
	 * @since 2.2.1
	 * @var int[]
	 */
	private $resolved = array();

	/**
	 * Constructor.
	 *
	 * @since 2.2.1
	 *
	 * @param Nested_Menus_Request_Context $context Request checks.
	 */
	public function __construct( Nested_Menus_Request_Context $context ) {
		$this->context = $context;
	}

	/**
	 * Registers the hooks that drop what has been remembered.
	 *
	 * Every way a menu or a menu item changes during a request is listened for,
	 * core's and this plugin's alike, so a stale answer cannot outlive a write.
	 *
	 * @since 2.2.1
	 *
	 * @return void
	 */
	public function register_hooks() {
		foreach ( array( 'wp_update_nav_menu_item', 'wp_update_nav_menu', 'wp_delete_nav_menu', 'deleted_post' ) as $hook ) {
			add_action( $hook, array( $this, 'forget' ) );
		}
	}

	/**
	 * Drops everything remembered about the site's menus.
	 *
	 * @since 2.2.1
	 *
	 * @return void
	 */
	public function forget() {
		$this->items    = array();
		$this->menus    = null;
		$this->resolved = array();
	}

	/**
	 * Resolves a menu ID or slug to a nav menu term ID.
	 *
	 * @since 2.0.0
	 *
	 * @param string|int $identifier Menu ID or slug.
	 * @return int Term ID, or 0 when no such menu exists.
	 */
	public function find_menu_id( $identifier ) {
		if ( is_numeric( $identifier ) ) {
			$identifier = (int) $identifier;
		} elseif ( is_string( $identifier ) ) {
			$identifier = sanitize_title( $identifier );
		} else {
			return 0;
		}

		if ( empty( $identifier ) ) {
			return 0;
		}

		// Cast to string so that 12 and '12' share one entry rather than two.
		$key = (string) $identifier;

		if ( isset( $this->resolved[ $key ] ) ) {
			return $this->resolved[ $key ];
		}

		$menu = wp_get_nav_menu_object( $identifier );

		$this->resolved[ $key ] = $menu instanceof WP_Term ? (int) $menu->term_id : 0;

		return $this->resolved[ $key ];
	}

	/**
	 * Returns the items of a menu.
	 *
	 * Remembered only where the answer is settled. On the front end these items
	 * pass through this plugin's own expansion filter, which gives a different
	 * answer for the same menu depending on where in the nesting it is being
	 * read from: expanded at the top level, deduplicated only at the outermost
	 * call, and left alone inside a menu that is already being expanded.
	 * Remembering one of those and handing it back for another would flatten
	 * the nesting it exists to build.
	 *
	 * @since 2.0.0
	 *
	 * @param int $menu_id Menu term ID.
	 * @return array Menu items. Empty array when the menu is empty or missing.
	 */
	public function get_items( $menu_id ) {
		$menu_id    = (int) $menu_id;
		$repeatable = ! $this->context->allows_expansion();

		if ( $repeatable && isset( $this->items[ $menu_id ] ) ) {
			return $this->items[ $menu_id ];
		}

		$items = wp_get_nav_menu_items( $menu_id );
		$items = is_array( $items ) ? $items : array();

		if ( $repeatable ) {
			$this->items[ $menu_id ] = $items;
		}

		return $items;
	}

	/**
	 * Returns every nav menu registered on the site.
	 *
	 * @since 2.0.0
	 *
	 * @return array Array of WP_Term objects.
	 */
	public function get_menus() {
		if ( null !== $this->menus ) {
			return $this->menus;
		}

		$menus = wp_get_nav_menus();

		$this->menus = is_array( $menus ) ? $menus : array();

		return $this->menus;
	}
}

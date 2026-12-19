<?php
/**
 * Attaches menu expansion to the menu item query.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Front end entry point for the plugin.
 *
 * Decides whether a given menu should be expanded on the current request and
 * leaves the result in the shape wp_nav_menu() expects.
 *
 * @since 2.0.0
 */
final class Nested_Menus_Menu_Injector implements Nested_Menus_Hookable {

	/**
	 * Request checks.
	 *
	 * @since 2.0.0
	 * @var Nested_Menus_Request_Context
	 */
	private $context;

	/**
	 * Loop and depth protection.
	 *
	 * @since 2.0.0
	 * @var Nested_Menus_Recursion_Guard
	 */
	private $guard;

	/**
	 * Menu expansion.
	 *
	 * @since 2.0.0
	 * @var Nested_Menus_Item_Expander
	 */
	private $expander;

	/**
	 * Constructor.
	 *
	 * @since 2.0.0
	 *
	 * @param Nested_Menus_Request_Context $context  Request checks.
	 * @param Nested_Menus_Recursion_Guard $guard    Loop and depth protection.
	 * @param Nested_Menus_Item_Expander   $expander Menu expansion.
	 */
	public function __construct(
		Nested_Menus_Request_Context $context,
		Nested_Menus_Recursion_Guard $guard,
		Nested_Menus_Item_Expander $expander
	) {
		$this->context  = $context;
		$this->guard    = $guard;
		$this->expander = $expander;
	}

	/**
	 * Registers the plugin's front end hooks.
	 *
	 * @since 2.0.0
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_filter( 'wp_get_nav_menu_items', array( $this, 'filter_menu_items' ), 20, 2 );
	}

	/**
	 * Adds each item's nested menu to the list of menu items.
	 *
	 * @since 2.0.0
	 *
	 * @param array   $items Menu items.
	 * @param WP_Term $menu  The menu being read.
	 * @return array Menu items, expanded where appropriate.
	 */
	public function filter_menu_items( $items, $menu ) {
		if ( ! $this->context->allows_expansion() ) {
			return $items;
		}

		if ( empty( $items ) || ! is_array( $items ) || empty( $menu->term_id ) ) {
			return $items;
		}

		/**
		 * Filters whether a menu should be expanded at all.
		 *
		 * @since 1.0.0
		 *
		 * @param bool    $enabled Whether to expand the menu. Default true.
		 * @param WP_Term $menu    The menu being read.
		 */
		if ( ! apply_filters( 'nstm_enabled', true, $menu ) ) {
			return $items;
		}

		$menu_id = (int) $menu->term_id;

		if ( $this->guard->is_expanding( $menu_id ) ) {
			return $items;
		}

		// Nested menus are read through this same filter, so this call is the
		// outermost one only when nothing else is being expanded yet.
		$is_outermost = 0 === $this->guard->depth();

		$this->guard->enter( $menu_id );

		// A callback on nstm_nested_item that throws must not leave this menu on
		// the stack, which would suppress every later expansion of it.
		try {
			$items = $this->expander->expand( $items );
		} finally {
			$this->guard->leave();
		}

		if ( ! $is_outermost ) {
			return $items;
		}

		return $this->normalize_order( $this->deduplicate_ids( $items ) );
	}

	/**
	 * Gives every menu item a database ID that appears only once.
	 *
	 * A menu attached to two different items appears twice in the same tree.
	 * Walker::display_element() collects children by db_id and discards each
	 * bucket after using it, so the second copy of a repeated item would render
	 * without its sub-items. Repeats are given a negative ID instead, which no
	 * post can have, and their children are pointed at the new ID.
	 *
	 * Items are stored in display order, so a parent is always renumbered before
	 * the children that refer to it.
	 *
	 * @since 2.0.1
	 *
	 * @param array $items Menu items.
	 * @return array Menu items with unique database IDs.
	 */
	private function deduplicate_ids( array $items ) {
		$seen        = array();
		$replaced    = array();
		$placeholder = 0;

		foreach ( $items as $item ) {
			if ( ! is_object( $item ) ) {
				continue;
			}

			$db_id = Nested_Menus_Item_Expander::db_id_of( $item );

			if ( $db_id > 0 && ! isset( $seen[ $db_id ] ) ) {
				$seen[ $db_id ]     = true;
				$replaced[ $db_id ] = $db_id;
			} else {
				--$placeholder;

				$replaced[ $db_id ] = $placeholder;
				$item->db_id        = $placeholder;
			}

			$parent = isset( $item->menu_item_parent ) ? (int) $item->menu_item_parent : 0;

			if ( $parent > 0 && isset( $replaced[ $parent ] ) ) {
				$item->menu_item_parent = (string) $replaced[ $parent ];
			}
		}

		return $items;
	}

	/**
	 * Renumbers menu_order so that no two items share a value.
	 *
	 * Inside wp_nav_menu() the working array is keyed by menu_order, so
	 * duplicates coming from an injected menu would drop items from the output.
	 *
	 * @since 1.1.0
	 *
	 * @param array $items Menu items.
	 * @return array Menu items with unique, sequential menu_order values.
	 */
	private function normalize_order( array $items ) {
		$order = 1;

		foreach ( $items as $item ) {
			if ( ! is_object( $item ) ) {
				continue;
			}

			$item->menu_order = $order++;
		}

		return $items;
	}
}

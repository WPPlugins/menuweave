<?php
/**
 * Injects nested menus into a list of menu items.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Expands the menu items that have a nested menu attached.
 *
 * @since 2.0.0
 */
final class Nested_Menus_Item_Expander {

	/**
	 * CSS class added to a menu item that pulls in a nested menu.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const HOST_CLASS = 'nstm-has-nested-menu';

	/**
	 * CSS class added to every injected menu item.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const CHILD_CLASS = 'nstm-nested-item';

	/**
	 * Nested menu lookup.
	 *
	 * @since 2.0.0
	 * @var Nested_Menus_Menu_Resolver
	 */
	private $resolver;

	/**
	 * Menu reads.
	 *
	 * @since 2.0.0
	 * @var Nested_Menus_Menu_Repository
	 */
	private $menus;

	/**
	 * Loop and depth protection.
	 *
	 * @since 2.0.0
	 * @var Nested_Menus_Recursion_Guard
	 */
	private $guard;

	/**
	 * Constructor.
	 *
	 * @since 2.0.0
	 *
	 * @param Nested_Menus_Menu_Resolver   $resolver Nested menu lookup.
	 * @param Nested_Menus_Menu_Repository $menus    Menu reads.
	 * @param Nested_Menus_Recursion_Guard $guard    Loop and depth protection.
	 */
	public function __construct(
		Nested_Menus_Menu_Resolver $resolver,
		Nested_Menus_Menu_Repository $menus,
		Nested_Menus_Recursion_Guard $guard
	) {
		$this->resolver = $resolver;
		$this->menus    = $menus;
		$this->guard    = $guard;
	}

	/**
	 * Returns the menu items with each nested menu inserted after its host item.
	 *
	 * Injected items keep the database IDs they were stored with. Those IDs are
	 * made unique once the whole tree is built, by
	 * Nested_Menus_Menu_Injector::deduplicate_ids().
	 *
	 * @since 2.0.0
	 *
	 * @param array $items Menu items.
	 * @return array Menu items, including the injected ones.
	 */
	public function expand( array $items ) {
		$items  = array_values( $items );
		$count  = count( $items );
		$result = array();

		for ( $position = 0; $position < $count; $position++ ) {
			$item = $items[ $position ];

			if ( ! is_object( $item ) ) {
				$result[] = $item;
				continue;
			}

			// Menu items are shared with other code, so the originals are left
			// untouched and a copy is modified instead.
			$item     = clone $item;
			$result[] = $item;

			$nested_id = $this->resolver->resolve( $item );

			if ( ! $this->can_expand( $nested_id ) ) {
				continue;
			}

			$children = $this->build_children( $item, $nested_id );

			if ( empty( $children ) || $this->already_inserted( $items, $position, $children ) ) {
				continue;
			}

			$result        = array_merge( $result, $children );
			$item->classes = array_merge( $this->classes_of( $item ), array( self::HOST_CLASS ) );
		}

		return $result;
	}

	/**
	 * Determines whether a nested menu has already been put in by something else.
	 *
	 * An older copy of this plugin, from before it was renamed, reads the same
	 * setting from the same place and inserts the same menu on the same hook.
	 * Left alone, both insert it and every nested item appears twice on the
	 * front end.
	 *
	 * The test is what sits immediately after the host item. A nav menu item
	 * belongs to exactly one menu, so an item of the nested menu cannot be an
	 * item of this one: finding one there means somebody has already put it
	 * there, and this expansion would be the second copy.
	 *
	 * @since 2.3.0
	 *
	 * @param array $items    The menu items as they arrived.
	 * @param int   $position Position of the host item within them.
	 * @param array $children The items about to be inserted after it.
	 * @return bool True when they are already there.
	 */
	private function already_inserted( array $items, $position, array $children ) {
		$next = $position + 1;

		if ( ! isset( $items[ $next ] ) || ! is_object( $items[ $next ] ) ) {
			return false;
		}

		$following = self::db_id_of( $items[ $next ] );

		if ( $following < 1 ) {
			return false;
		}

		foreach ( $children as $child ) {
			if ( is_object( $child ) && self::db_id_of( $child ) === $following ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Returns the database ID of a menu item.
	 *
	 * Menu items added by other plugins do not always carry every property core
	 * sets, so both are read defensively.
	 *
	 * @since 2.0.1
	 *
	 * @param object $item Menu item.
	 * @return int Database ID, or 0 when the item has neither property.
	 */
	public static function db_id_of( $item ) {
		if ( isset( $item->db_id ) ) {
			return (int) $item->db_id;
		}

		return isset( $item->ID ) ? (int) $item->ID : 0;
	}

	/**
	 * Determines whether a menu may be inserted at the current point in the tree.
	 *
	 * @since 2.0.0
	 *
	 * @param int $nested_id Menu term ID, or 0 when the item has no nested menu.
	 * @return bool True if the menu may be inserted.
	 */
	private function can_expand( $nested_id ) {
		if ( $nested_id < 1 ) {
			return false;
		}

		if ( $this->guard->is_expanding( $nested_id ) ) {
			return false;
		}

		return ! $this->guard->is_at_max_depth();
	}

	/**
	 * Reads a nested menu and reparents its items under the host menu item.
	 *
	 * The read passes back through the wp_get_nav_menu_items filter, which is
	 * what allows a nested menu to contain nested menus of its own.
	 *
	 * @since 2.0.0
	 *
	 * @param WP_Post $host      Menu item the nested menu is attached to.
	 * @param int     $nested_id Term ID of the menu to insert.
	 * @return array Injected menu items.
	 */
	private function build_children( $host, $nested_id ) {
		$children = array();
		$host_id  = (string) self::db_id_of( $host );

		foreach ( $this->menus->get_items( $nested_id ) as $child ) {
			if ( ! is_object( $child ) ) {
				continue;
			}

			$child = clone $child;

			// Items at the top of the nested menu become children of the host.
			// Deeper items keep their own parent, so their hierarchy survives.
			if ( $this->is_top_level( $child ) ) {
				$child->menu_item_parent = $host_id;
			}

			$child->classes = array_merge( $this->classes_of( $child ), array( self::CHILD_CLASS ) );

			// Read the same forgiving way as $host_id above: an item supplied
			// by another plugin does not always carry every property core sets.
			$child->nstm_host = self::db_id_of( $host );

			/**
			 * Filters an item taken from a nested menu before it is injected.
			 *
			 * Returning anything other than an object removes the item.
			 *
			 * @since 1.0.0
			 *
			 * @param WP_Post $child     The injected menu item.
			 * @param WP_Post $host      The menu item it was attached to.
			 * @param int     $nested_id Term ID of the menu it came from.
			 */
			$child = apply_filters( 'nstm_nested_item', $child, $host, $nested_id );

			if ( is_object( $child ) ) {
				$children[] = $child;
			}
		}

		return $children;
	}

	/**
	 * Returns the CSS classes of a menu item.
	 *
	 * @since 2.0.1
	 *
	 * @param object $item Menu item.
	 * @return array CSS classes.
	 */
	private function classes_of( $item ) {
		return isset( $item->classes ) ? (array) $item->classes : array();
	}

	/**
	 * Determines whether a menu item sits at the top of its own menu.
	 *
	 * @since 2.0.0
	 *
	 * @param object $item Menu item.
	 * @return bool True if the item has no parent.
	 */
	private function is_top_level( $item ) {
		return empty( $item->menu_item_parent ) || '0' === (string) $item->menu_item_parent;
	}
}

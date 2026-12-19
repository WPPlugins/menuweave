<?php
/**
 * Puts a menu's items in the order they can be copied in.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Flattens a menu into an order where every parent precedes its children.
 *
 * Copying in this order is what lets a menu of any depth be duplicated in a
 * single pass: by the time a child is copied, its parent already has a new ID
 * to point at.
 *
 * @since 2.1.0
 */
final class Nested_Menus_Menu_Item_Order {

	/**
	 * Menu reads.
	 *
	 * @since 2.1.0
	 * @var Nested_Menus_Menu_Repository
	 */
	private $menus;

	/**
	 * Constructor.
	 *
	 * @since 2.1.0
	 *
	 * @param Nested_Menus_Menu_Repository $menus Menu reads.
	 */
	public function __construct( Nested_Menus_Menu_Repository $menus ) {
		$this->menus = $menus;
	}

	/**
	 * Returns a menu's item IDs, parents before children.
	 *
	 * Items are walked depth first from the top level down, each level in
	 * menu_order. An item already reached is never visited twice, so a parent
	 * chain that loops cannot spin here.
	 *
	 * @since 2.1.0
	 *
	 * @param int $menu_id Menu term ID.
	 * @return int[] Menu item post IDs, parents before children.
	 */
	public function for_menu( $menu_id ) {
		$items = $this->menus->get_items( (int) $menu_id );

		if ( empty( $items ) ) {
			return array();
		}

		$children = $this->group_by_parent( $items );
		$visited  = array();
		$ordered  = $this->walk( $children, $visited );

		return array_merge( $ordered, $this->unreachable( $items, $visited ) );
	}

	/**
	 * Returns the chosen items of a menu, parents before children.
	 *
	 * The full order already puts every parent ahead of its children, and
	 * removing items from a list cannot disturb the relative order of the ones
	 * left, so filtering it is enough. A chosen item whose parent was not
	 * chosen keeps its place in the sequence and is copied as a top level item,
	 * because the duplicator has no new ID to point it at.
	 *
	 * @since 2.2.0
	 *
	 * @param int   $menu_id  Menu term ID.
	 * @param int[] $selected Menu item post IDs to keep.
	 * @return int[] The chosen item IDs, parents before children.
	 */
	public function for_items( $menu_id, array $selected ) {
		if ( empty( $selected ) ) {
			return array();
		}

		$wanted  = array_fill_keys( array_map( 'intval', $selected ), true );
		$ordered = array();

		foreach ( $this->for_menu( $menu_id ) as $item_id ) {
			if ( isset( $wanted[ (int) $item_id ] ) ) {
				$ordered[] = (int) $item_id;
			}
		}

		return $ordered;
	}

	/**
	 * Walks the tree depth first from the top level.
	 *
	 * @since 2.1.0
	 *
	 * @param array $children Parent item ID to an array of child item IDs.
	 * @param array $visited  Item IDs already emitted. Passed by reference.
	 * @return int[] Menu item post IDs in copy order.
	 */
	private function walk( array $children, array &$visited ) {
		$ordered = array();

		// Reversed so the first top level item is the first one popped.
		$stack = array_reverse( isset( $children[0] ) ? $children[0] : array() );

		while ( ! empty( $stack ) ) {
			$item_id = (int) array_pop( $stack );

			if ( isset( $visited[ $item_id ] ) ) {
				continue;
			}

			$visited[ $item_id ] = true;
			$ordered[]           = $item_id;

			if ( ! isset( $children[ $item_id ] ) ) {
				continue;
			}

			foreach ( array_reverse( $children[ $item_id ] ) as $child_id ) {
				$stack[] = $child_id;
			}
		}

		return $ordered;
	}

	/**
	 * Returns the items the walk never reached.
	 *
	 * Every item is reachable from the top level unless its parent chain loops
	 * back on itself, which only corrupt data can produce. Those items are
	 * appended rather than left out, so a duplicate is never quietly missing
	 * part of the menu; whichever of them is copied first simply ends up at the
	 * top level.
	 *
	 * @since 2.1.0
	 *
	 * @param array $items   The menu's items.
	 * @param array $visited Item IDs the walk emitted.
	 * @return int[] Menu item post IDs, in menu_order.
	 */
	private function unreachable( array $items, array $visited ) {
		$remaining = array();

		foreach ( $this->sorted( $items ) as $item ) {
			if ( ! isset( $visited[ (int) $item->ID ] ) ) {
				$remaining[] = (int) $item->ID;
			}
		}

		return $remaining;
	}

	/**
	 * Groups item IDs under their parent, each group in menu_order.
	 *
	 * An item whose parent is not part of the menu is grouped under 0 so it is
	 * copied as a top level item rather than dropped.
	 *
	 * @since 2.1.0
	 *
	 * @param array $items The menu's items.
	 * @return array Parent item ID to an array of child item IDs.
	 */
	private function group_by_parent( array $items ) {
		$present = array();

		foreach ( $items as $item ) {
			$present[ (int) $item->ID ] = true;
		}

		$children = array();

		foreach ( $this->sorted( $items ) as $item ) {
			$parent = (int) $item->menu_item_parent;

			if ( ! isset( $present[ $parent ] ) ) {
				$parent = 0;
			}

			$children[ $parent ][] = (int) $item->ID;
		}

		return $children;
	}

	/**
	 * Returns the items ordered by position, then by ID.
	 *
	 * @since 2.1.0
	 *
	 * @param array $items The menu's items.
	 * @return array The items, sorted.
	 */
	private function sorted( array $items ) {
		$sorted = $items;

		usort(
			$sorted,
			function ( $a, $b ) {
				$order = (int) $a->menu_order - (int) $b->menu_order;

				return 0 !== $order ? $order : (int) $a->ID - (int) $b->ID;
			}
		);

		return $sorted;
	}
}

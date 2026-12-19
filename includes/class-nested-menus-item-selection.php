<?php
/**
 * Turns a posted set of menu item IDs into something safe to act on.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads a menu's hierarchy and answers questions about a selection within it.
 *
 * A selection arrives from the browser as a list of numbers, which is to say
 * from somewhere that cannot be trusted about which menu those numbers belong
 * to. Everything here starts from the menu's own items, so an ID that is not in
 * the menu simply never appears in the answer, whatever was posted.
 *
 * @since 2.2.0
 */
final class Nested_Menus_Item_Selection {

	/**
	 * Menu reads.
	 *
	 * @since 2.2.0
	 * @var Nested_Menus_Menu_Repository
	 */
	private $menus;

	/**
	 * Constructor.
	 *
	 * @since 2.2.0
	 *
	 * @param Nested_Menus_Menu_Repository $menus Menu reads.
	 */
	public function __construct( Nested_Menus_Menu_Repository $menus ) {
		$this->menus = $menus;
	}

	/**
	 * Returns a menu's items as a map of item ID to parent item ID.
	 *
	 * An item whose parent is not itself in the menu is reported as top level,
	 * the same way the copy order treats it, so a damaged parent reference
	 * cannot put an item beyond reach of everything here.
	 *
	 * @since 2.2.0
	 *
	 * @param int $menu_id Menu term ID.
	 * @return int[] Item ID to parent item ID, 0 for top level.
	 */
	public function parents( $menu_id ) {
		$items   = $this->menus->get_items( (int) $menu_id );
		$present = array();

		foreach ( $items as $item ) {
			if ( is_object( $item ) && ! empty( $item->ID ) ) {
				$present[ (int) $item->ID ] = true;
			}
		}

		$parents = array();

		foreach ( $items as $item ) {
			if ( ! is_object( $item ) || empty( $item->ID ) ) {
				continue;
			}

			$parent = isset( $item->menu_item_parent ) ? (int) $item->menu_item_parent : 0;

			$parents[ (int) $item->ID ] = isset( $present[ $parent ] ) ? $parent : 0;
		}

		return $parents;
	}

	/**
	 * Returns the title shown for each item of a menu.
	 *
	 * The displayed title, not the stored one: an item that follows the title
	 * of the post it points at stores nothing, and a list of blank rows is no
	 * use either to choose from or to check before deleting.
	 *
	 * @since 2.2.0
	 *
	 * @param int $menu_id Menu term ID.
	 * @return string[] Item ID to title.
	 */
	public function titles( $menu_id ) {
		$titles = array();

		foreach ( $this->menus->get_items( (int) $menu_id ) as $item ) {
			if ( ! is_object( $item ) || empty( $item->ID ) ) {
				continue;
			}

			$title = isset( $item->title ) ? (string) $item->title : '';

			$titles[ (int) $item->ID ] = '' !== trim( $title )
				? $title
				/* translators: %d: menu item post ID. */
				: sprintf( __( '(no title) #%d', 'menuweave' ), (int) $item->ID );
		}

		return $titles;
	}

	/**
	 * Keeps only the posted IDs that are items of the given menu.
	 *
	 * @since 2.2.0
	 *
	 * @param array $parents Item ID to parent item ID, from parents().
	 * @param int[] $posted  Item IDs as posted.
	 * @return int[] The IDs that belong to the menu, each appearing once.
	 */
	public function belonging( array $parents, array $posted ) {
		$kept = array();

		foreach ( $posted as $item_id ) {
			$item_id = (int) $item_id;

			if ( isset( $parents[ $item_id ] ) ) {
				$kept[ $item_id ] = true;
			}
		}

		return array_keys( $kept );
	}

	/**
	 * Adds every descendant of the given items to the selection.
	 *
	 * The screens tick descendants as the boxes are clicked, so this is not
	 * normally what decides a selection. It is here for callers that must not
	 * leave a child behind whatever the browser sent.
	 *
	 * @since 2.2.0
	 *
	 * @param array $parents  Item ID to parent item ID, from parents().
	 * @param int[] $selected Item IDs.
	 * @return int[] The selection and everything beneath it.
	 */
	public function with_descendants( array $parents, array $selected ) {
		$children = array();

		foreach ( $parents as $item_id => $parent_id ) {
			$children[ $parent_id ][] = $item_id;
		}

		$included = array();
		$stack    = array_values( $selected );

		while ( ! empty( $stack ) ) {
			$item_id = (int) array_pop( $stack );

			if ( isset( $included[ $item_id ] ) || ! isset( $parents[ $item_id ] ) ) {
				continue;
			}

			$included[ $item_id ] = true;

			if ( ! isset( $children[ $item_id ] ) ) {
				continue;
			}

			foreach ( $children[ $item_id ] as $child_id ) {
				$stack[] = $child_id;
			}
		}

		return array_keys( $included );
	}

	/**
	 * Works out where the survivors of a deletion should be attached.
	 *
	 * Deleting an item whose child is being kept would leave that child
	 * pointing at a post that no longer exists. WordPress does not drop such an
	 * item: Walker::walk() gathers items whose parent is missing and renders
	 * them at the top level, so a child kept back from a deletion would
	 * reappear as a top level entry. Moving it up to the nearest ancestor that
	 * survives is what the menu editor does when you delete a parent, and it is
	 * what the front end shows afterwards.
	 *
	 * @since 2.2.0
	 *
	 * @param array $parents Item ID to parent item ID, from parents().
	 * @param int[] $doomed  Item IDs about to be deleted.
	 * @return int[] Surviving item ID to its new parent item ID.
	 */
	public function reparent_map( array $parents, array $doomed ) {
		$going = array_fill_keys( array_map( 'intval', $doomed ), true );
		$moves = array();

		foreach ( $parents as $item_id => $parent_id ) {
			if ( isset( $going[ $item_id ] ) || ! isset( $going[ $parent_id ] ) ) {
				continue;
			}

			$moves[ $item_id ] = $this->surviving_ancestor( $parents, $going, $parent_id, (int) $item_id );
		}

		return $moves;
	}

	/**
	 * Walks up from an item until it finds an ancestor that is being kept.
	 *
	 * @since 2.2.0
	 *
	 * @param array $parents Item ID to parent item ID, from parents().
	 * @param array $going   Item IDs being deleted, as keys.
	 * @param int   $from    Item ID to start climbing from.
	 * @param int   $item_id The item being moved, which cannot be its own parent.
	 * @return int Item ID of the nearest surviving ancestor, or 0 for top level.
	 */
	private function surviving_ancestor( array $parents, array $going, $from, $item_id ) {
		$ancestor = (int) $from;
		$seen     = array();

		// A parent chain that loops back on itself would otherwise climb
		// forever. Such an item is treated as top level, as everywhere else.
		while ( $ancestor > 0 && isset( $going[ $ancestor ] ) && ! isset( $seen[ $ancestor ] ) ) {
			$seen[ $ancestor ] = true;
			$ancestor          = isset( $parents[ $ancestor ] ) ? (int) $parents[ $ancestor ] : 0;
		}

		/*
		 * Climbing a loop that runs back through the item itself would hand it
		 * its own ID, and a menu item that is its own parent is a tree no
		 * walker terminates on. Only corrupt data reaches this, and the top
		 * level is where every other part of the plugin puts such an item.
		 */
		if ( $ancestor === (int) $item_id || isset( $going[ $ancestor ] ) ) {
			return 0;
		}

		return $ancestor;
	}
}

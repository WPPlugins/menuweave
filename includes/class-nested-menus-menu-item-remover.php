<?php
/**
 * Deletes menu items.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Removes menu items for as long as the request may run.
 *
 * Built the same way as Nested_Menus_Menu_Duplicator and for the same reason: a
 * menu large enough to be worth selecting from in bulk is large enough that
 * deleting the selection in one request would not finish. The caller hands over
 * the whole remainder and is told how far it got.
 *
 * Deleting is permanent. WordPress does not trash a menu item either: the menu
 * editor calls wp_delete_post() with force, so a deleted item is gone and a
 * deletion is not undone by anything short of a backup.
 *
 * @since 2.2.0
 */
final class Nested_Menus_Menu_Item_Remover {

	/**
	 * Menu writes.
	 *
	 * @since 2.2.0
	 * @var Nested_Menus_Menu_Writer
	 */
	private $writer;

	/**
	 * How much this request may delete.
	 *
	 * @since 2.2.0
	 * @var Nested_Menus_Copy_Budget
	 */
	private $budget;

	/**
	 * Reads the items being deleted a batch at a time.
	 *
	 * @since 2.2.1
	 * @var Nested_Menus_Item_Cache
	 */
	private $cache;

	/**
	 * Constructor.
	 *
	 * @since 2.2.0
	 *
	 * @param Nested_Menus_Menu_Writer $writer Menu writes.
	 * @param Nested_Menus_Copy_Budget $budget How much this request may delete.
	 * @param Nested_Menus_Item_Cache  $cache  Reads items a batch at a time.
	 */
	public function __construct(
		Nested_Menus_Menu_Writer $writer,
		Nested_Menus_Copy_Budget $budget,
		Nested_Menus_Item_Cache $cache
	) {
		$this->writer = $writer;
		$this->budget = $budget;
		$this->cache  = $cache;
	}

	/**
	 * Moves the items that are being kept out from under the ones going.
	 *
	 * Run in full before the first item is deleted, and it is small however
	 * large the deletion: only an item that is being kept and whose parent is
	 * going appears in the map at all.
	 *
	 * @since 2.2.0
	 *
	 * @param int[] $moves Surviving item ID to its new parent item ID.
	 * @return void
	 */
	public function reparent( array $moves ) {
		foreach ( $moves as $item_id => $parent_id ) {
			$this->writer->set_item_parent( (int) $item_id, (int) $parent_id );
		}
	}

	/**
	 * Deletes items until the request runs out of time.
	 *
	 * One item is always deleted before the budget is consulted, so a deletion
	 * cannot stall however little time is left.
	 *
	 * @since 2.2.0
	 *
	 * @param int[] $item_ids Menu item post IDs still to delete.
	 * @return array How many items were taken under 'taken', how many were
	 *               deleted under 'deleted', how many could not be under
	 *               'failed', and the first reason under 'error'.
	 */
	public function remove( array $item_ids ) {
		$taken   = 0;
		$deleted = 0;
		$failed  = 0;
		$error   = '';

		/*
		 * As in the duplicator: the term count is otherwise recalculated once
		 * per item, which is the bulk of the cost. The controller counts the
		 * menu again when the job finishes, so a request cut off partway cannot
		 * leave the menu reporting a count it no longer has.
		 */
		wp_defer_term_counting( true );

		try {
			foreach ( $item_ids as $position => $item_id ) {
				// Reads the next batch in two queries rather than one apiece.
				$this->cache->reach( $item_ids, $position );

				$removed = $this->remove_item( (int) $item_id );

				if ( is_wp_error( $removed ) ) {
					++$failed;

					if ( '' === $error ) {
						$error = $removed->get_error_message();
					}
				} else {
					++$deleted;
				}

				// Counted whether or not the item could be deleted, so an item
				// that will not go is passed over rather than retried forever.
				++$taken;

				if ( ! $this->budget->has_time_left() ) {
					break;
				}
			}
		} finally {
			wp_defer_term_counting( false );
		}

		return array(
			'taken'   => $taken,
			'deleted' => $deleted,
			'failed'  => $failed,
			'error'   => $error,
		);
	}

	/**
	 * Deletes one menu item.
	 *
	 * An item that has already gone is reported as deleted rather than as a
	 * failure: a job resumed after a request that died partway can offer an
	 * item that the dead request had in fact removed, and the person deleting
	 * it asked for it to be gone, which it is.
	 *
	 * @since 2.2.0
	 *
	 * @param int $item_id Menu item post ID.
	 * @return true|WP_Error True once the item is gone, or why it is not.
	 */
	private function remove_item( $item_id ) {
		$item = get_post( $item_id );

		if ( ! $item instanceof WP_Post ) {
			return true;
		}

		if ( 'nav_menu_item' !== $item->post_type ) {
			return new WP_Error(
				'nstm_not_a_menu_item',
				sprintf(
					/* translators: %d: post ID. */
					__( 'Item %d is not a menu item and was left alone.', 'menuweave' ),
					(int) $item_id
				)
			);
		}

		if ( ! $this->writer->delete_item( $item_id ) ) {
			return new WP_Error(
				'nstm_delete_failed',
				sprintf(
					/* translators: %d: menu item post ID. */
					__( 'Item %d could not be deleted.', 'menuweave' ),
					(int) $item_id
				)
			);
		}

		return true;
	}
}

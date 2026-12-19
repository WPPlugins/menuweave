<?php
/**
 * Loads menu items into the object cache ahead of being read one by one.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fetches menu items and their meta a batch at a time.
 *
 * Copying and deleting both walk a list of item IDs and read each item and its
 * meta in turn, which without this is two queries per item: on a menu of seven
 * hundred items, fifteen hundred queries to do a job that needs a few dozen.
 * Reading them in batches puts each batch into the object cache in two queries,
 * after which get_post() and get_post_meta() answer from memory.
 *
 * Batched rather than done in one go because the caller usually stops partway,
 * when the request runs out of time. Fetching the whole remainder would load
 * hundreds of items to use twenty of them, and hold all of them in memory.
 *
 * @since 2.2.1
 */
final class Nested_Menus_Item_Cache {

	/**
	 * How many items are fetched at a time.
	 *
	 * Large enough that the queries are few, small enough that a request which
	 * stops early has not read much it did not use.
	 *
	 * @since 2.2.1
	 * @var int
	 */
	const BATCH = 100;

	/**
	 * Item IDs already fetched, as keys.
	 *
	 * @since 2.2.1
	 * @var array
	 */
	private $loaded = array();

	/**
	 * Makes sure an item is in the cache, fetching its batch if it is not.
	 *
	 * @since 2.2.1
	 *
	 * @param int[] $item_ids The whole list being walked, in order.
	 * @param int   $position Position in that list about to be read.
	 * @return void
	 */
	public function reach( array $item_ids, $position ) {
		$position = (int) $position;

		if ( ! isset( $item_ids[ $position ] ) || isset( $this->loaded[ (int) $item_ids[ $position ] ] ) ) {
			return;
		}

		$this->prime( array_slice( $item_ids, $position, self::BATCH ) );
	}

	/**
	 * Loads the given items and their meta into the object cache.
	 *
	 * @since 2.2.1
	 *
	 * @param int[] $item_ids Menu item post IDs.
	 * @return void
	 */
	public function prime( array $item_ids ) {
		$wanted = array();

		foreach ( $item_ids as $item_id ) {
			$item_id = (int) $item_id;

			if ( $item_id > 0 && ! isset( $this->loaded[ $item_id ] ) ) {
				$wanted[]                 = $item_id;
				$this->loaded[ $item_id ] = true;
			}
		}

		if ( empty( $wanted ) ) {
			return;
		}

		/*
		 * The posts are fetched for their effect on the cache rather than for
		 * the return value. Meta is asked for separately below, and the term
		 * cache is not wanted at all: nothing here reads an item's taxonomy,
		 * and priming it would add a query per batch for nobody.
		 */
		get_posts(
			array(
				'post__in'               => $wanted,
				'post_type'              => 'nav_menu_item',
				'post_status'            => 'any',
				'posts_per_page'         => count( $wanted ),
				'orderby'                => 'post__in',
				'no_found_rows'          => true,
				'suppress_filters'       => false,
				'update_post_term_cache' => false,
				'update_post_meta_cache' => false,
			)
		);

		update_meta_cache( 'post', $wanted );
	}
}

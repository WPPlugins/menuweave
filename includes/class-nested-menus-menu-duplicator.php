<?php
/**
 * Copies menu items into another menu.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reproduces menu items in a target menu.
 *
 * Copies for as long as the request may run, so a menu of any size can be
 * copied across several requests without anyone deciding in advance how many
 * items that takes. The caller supplies the items in the order given by
 * Nested_Menus_Menu_Item_Order, which puts every parent ahead of its children,
 * and carries the map of old item IDs to new ones between requests. That map is
 * how a child finds the new ID of its parent, so nesting survives without a
 * second pass over the menu.
 *
 * @since 2.1.0
 */
final class Nested_Menus_Menu_Duplicator {

	/**
	 * Meta keys wp_update_nav_menu_item() writes itself.
	 *
	 * These are passed as arguments instead of being copied, so copying them
	 * afterwards would either duplicate or undo core's own value. Everything
	 * else on an item, including this plugin's own nested menu setting and
	 * anything a theme added, is copied verbatim.
	 *
	 * @since 2.1.0
	 * @var string[]
	 */
	const HANDLED_META_KEYS = array(
		'_menu_item_type',
		'_menu_item_menu_item_parent',
		'_menu_item_object_id',
		'_menu_item_object',
		'_menu_item_target',
		'_menu_item_classes',
		'_menu_item_xfn',
		'_menu_item_url',
	);

	/**
	 * Meta keys that describe the old item rather than its content.
	 *
	 * @since 2.1.0
	 * @var string[]
	 */
	const SKIPPED_META_KEYS = array(
		'_edit_lock',
		'_edit_last',
		'_menu_item_orphaned_item',
		'_wp_old_slug',
	);

	/**
	 * Menu writes.
	 *
	 * @since 2.1.0
	 * @var Nested_Menus_Menu_Writer
	 */
	private $writer;

	/**
	 * How much this request may copy.
	 *
	 * @since 2.1.0
	 * @var Nested_Menus_Copy_Budget
	 */
	private $budget;

	/**
	 * Reads the items being copied a batch at a time.
	 *
	 * @since 2.2.1
	 * @var Nested_Menus_Item_Cache
	 */
	private $cache;

	/**
	 * Constructor.
	 *
	 * @since 2.1.0
	 *
	 * @param Nested_Menus_Menu_Writer $writer Menu writes.
	 * @param Nested_Menus_Copy_Budget $budget How much this request may copy.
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
	 * Copies items into the target menu until the request runs out of time.
	 *
	 * The whole remainder of the menu may be passed in; however far it gets is
	 * reported back, and the caller resumes from there on the next request. One
	 * item is always copied before the budget is consulted, so a copy cannot
	 * stall however little time is left.
	 *
	 * @since 2.1.0
	 *
	 * @param int   $target_menu_id Menu term ID to copy into.
	 * @param int[] $item_ids       Menu item post IDs still to copy, in copy order.
	 * @param int[] $id_map         Old item ID to new item ID, from earlier requests.
	 * @return array The map under 'id_map', how many items were taken under
	 *               'copied', how many of those became items under 'created',
	 *               how many could not under 'failed', and the first reason
	 *               given under 'error'.
	 */
	public function copy( $target_menu_id, array $item_ids, array $id_map ) {
		$target_menu_id = (int) $target_menu_id;
		$copied         = 0;
		$created        = 0;
		$failed         = 0;
		$error          = '';

		/*
		 * Term counts are otherwise recalculated once per item, which is the
		 * bulk of the cost on a large menu. Nothing resumes counting on our
		 * behalf, and the counts pending when it is switched off are only
		 * written then, so a callback on one of core's menu item hooks that
		 * throws would otherwise leave the new menu reporting the wrong number
		 * of items. Hence the finally.
		 */
		wp_defer_term_counting( true );

		try {
			foreach ( $item_ids as $position => $item_id ) {
				// Reads the next batch of items and their meta in two queries,
				// rather than two queries for every item in turn.
				$this->cache->reach( $item_ids, $position );

				$new_id = $this->copy_item( $target_menu_id, (int) $item_id, $id_map );

				if ( is_wp_error( $new_id ) ) {
					++$failed;

					// The first reason is the one reported: a copy that goes
					// wrong usually goes wrong the same way for every item, and
					// hundreds of identical messages would say no more than one.
					if ( '' === $error ) {
						$error = $new_id->get_error_message();
					}
				} elseif ( $new_id > 0 ) {
					$id_map[ (int) $item_id ] = $new_id;
					++$created;
				} else {
					++$failed;
				}

				// Counted whether or not the item could be copied, so an item
				// that cannot be created is passed over rather than retried
				// forever.
				++$copied;

				if ( ! $this->budget->has_time_left() ) {
					break;
				}
			}
		} finally {
			wp_defer_term_counting( false );
		}

		return array(
			'id_map'  => $id_map,
			'copied'  => $copied,
			'created' => $created,
			'failed'  => $failed,
			'error'   => $error,
		);
	}

	/**
	 * Copies one menu item into the target menu.
	 *
	 * @since 2.1.0
	 *
	 * @param int   $target_menu_id Menu term ID to copy into.
	 * @param int   $item_id        Menu item post ID to copy.
	 * @param int[] $id_map         Old item ID to new item ID.
	 * @return int|WP_Error Post ID of the new item, or the reason there is none.
	 */
	private function copy_item( $target_menu_id, $item_id, array $id_map ) {
		$item = get_post( $item_id );

		if ( ! $item instanceof WP_Post || 'nav_menu_item' !== $item->post_type ) {
			return new WP_Error(
				'nstm_not_a_menu_item',
				sprintf(
					/* translators: %d: menu item post ID. */
					__( 'Item %d is no longer a menu item.', 'menuweave' ),
					(int) $item_id
				)
			);
		}

		$meta    = $this->read_meta( $item_id );
		$missing = $this->missing_object( $meta );

		if ( $missing instanceof WP_Error ) {
			return $missing;
		}

		/*
		 * wp_update_nav_menu_item() is written for the menu editor, which posts
		 * slashed values and has them unslashed again on the way into the
		 * database. The values here come from the database already unslashed,
		 * so they are slashed to match; without that a title containing a
		 * backslash loses it, and a title core compares against the original
		 * object's is compared in the wrong form.
		 */
		$new_id = $this->writer->create_item(
			$target_menu_id,
			wp_slash( $this->item_args( $item, $meta, $id_map ) )
		);

		if ( is_wp_error( $new_id ) ) {
			return $new_id;
		}

		$new_id = (int) $new_id;

		if ( $new_id > 0 ) {
			$this->copy_meta( $meta, $new_id );
		}

		return $new_id;
	}

	/**
	 * Builds the wp_update_nav_menu_item() arguments for one item.
	 *
	 * The stored post_title is used rather than the title the menu displays:
	 * core leaves it empty for an item that should follow the title of the post
	 * or term it points at, and copying the displayed title instead would pin
	 * the copy to whatever that title happens to be today.
	 *
	 * @since 2.1.0
	 *
	 * @param WP_Post $item   Menu item being copied.
	 * @param array   $meta   The item's meta, keys to arrays of values.
	 * @param int[]   $id_map Old item ID to new item ID.
	 * @return array Arguments for wp_update_nav_menu_item().
	 */
	private function item_args( WP_Post $item, array $meta, array $id_map ) {
		$parent  = (int) $this->meta_value( $meta, '_menu_item_menu_item_parent' );
		$type    = (string) $this->meta_value( $meta, '_menu_item_type' );
		$classes = $this->meta_value( $meta, '_menu_item_classes' );

		return array(
			'menu-item-db-id'       => 0,
			'menu-item-object-id'   => (int) $this->meta_value( $meta, '_menu_item_object_id' ),
			'menu-item-object'      => (string) $this->meta_value( $meta, '_menu_item_object' ),
			'menu-item-parent-id'   => isset( $id_map[ $parent ] ) ? (int) $id_map[ $parent ] : 0,

			/*
			 * The stored position, which core honours except for a zero: it
			 * reads that as "no position given" and appends instead. Items are
			 * copied in menu order, so an item stored at zero is the first one
			 * copied and arrives in an empty menu, where appending lands it at
			 * zero regardless. Checked against a live install.
			 */
			'menu-item-position'    => (int) $item->menu_order,
			'menu-item-type'        => $type,
			'menu-item-title'       => $item->post_title,
			// Core stores a URL for custom links only; the rest are generated.
			'menu-item-url'         => 'custom' === $type ? (string) $this->meta_value( $meta, '_menu_item_url' ) : '',
			'menu-item-description' => $item->post_content,
			'menu-item-attr-title'  => $item->post_excerpt,
			'menu-item-target'      => (string) $this->meta_value( $meta, '_menu_item_target' ),
			'menu-item-classes'     => is_array( $classes ) ? implode( ' ', $classes ) : (string) $classes,
			'menu-item-xfn'         => (string) $this->meta_value( $meta, '_menu_item_xfn' ),
			'menu-item-status'      => 'publish',
		);
	}

	/**
	 * Reports a menu item whose post, term or archive no longer exists.
	 *
	 * Core reads the object a non-custom item points at in order to work out
	 * the item's title and parent, and wp_update_nav_menu_item() does so
	 * without checking that the object is still there. Handing it an item pointing at a
	 * deleted post or term ends the whole request, which loses the response the
	 * browser is waiting for and the record of everything the request had
	 * already copied. Such an item is reported instead, so the rest of the menu
	 * still copies and the screen can say which item was left out.
	 *
	 * @since 2.1.1
	 *
	 * @param array $meta The item's meta, keys to arrays of values.
	 * @return WP_Error|null The error when the object is gone, null otherwise.
	 */
	private function missing_object( array $meta ) {
		$type      = (string) $this->meta_value( $meta, '_menu_item_type' );
		$object    = (string) $this->meta_value( $meta, '_menu_item_object' );
		$object_id = (int) $this->meta_value( $meta, '_menu_item_object_id' );

		if ( 'post_type' === $type ) {
			$found = get_post( $object_id ) instanceof WP_Post;
		} elseif ( 'taxonomy' === $type ) {
			$found = get_term( $object_id, $object ) instanceof WP_Term;
		} elseif ( 'post_type_archive' === $type ) {
			$found = post_type_exists( $object );
		} else {
			// A custom link points at nothing, so there is nothing to miss.
			return null;
		}

		if ( $found ) {
			return null;
		}

		return new WP_Error(
			'nstm_missing_object',
			sprintf(
				/* translators: 1: menu item type, such as post_type, 2: the ID or name it points at. */
				__( 'An item pointing at a %1$s that no longer exists (%2$s) was left out.', 'menuweave' ),
				$object,
				'post_type_archive' === $type ? $object : (string) $object_id
			)
		);
	}

	/**
	 * Copies the meta core did not write itself onto the new item.
	 *
	 * @since 2.1.0
	 *
	 * @param array $meta   The source item's meta, keys to arrays of values.
	 * @param int   $new_id Post ID of the new item.
	 * @return void
	 */
	private function copy_meta( array $meta, $new_id ) {
		$handled = array_merge( self::HANDLED_META_KEYS, self::SKIPPED_META_KEYS );

		foreach ( $meta as $key => $values ) {
			if ( in_array( $key, $handled, true ) ) {
				continue;
			}

			foreach ( $values as $value ) {
				add_post_meta( (int) $new_id, $key, $value );
			}
		}
	}

	/**
	 * Returns every meta value on an item, unserialised.
	 *
	 * Raw database strings come back from get_post_meta() when no key is
	 * given, so the values are unserialised here.
	 *
	 * @since 2.1.0
	 *
	 * @param int $item_id Menu item post ID.
	 * @return array Meta keys to arrays of values.
	 */
	private function read_meta( $item_id ) {
		$meta = get_post_meta( (int) $item_id );

		if ( ! is_array( $meta ) ) {
			return array();
		}

		foreach ( $meta as $key => $values ) {
			$meta[ $key ] = array_map( 'maybe_unserialize', (array) $values );
		}

		return $meta;
	}

	/**
	 * Returns the first value stored under a meta key.
	 *
	 * @since 2.1.0
	 *
	 * @param array  $meta Meta keys to arrays of values.
	 * @param string $key  Meta key to read.
	 * @return mixed The value, or an empty string when the key is not set.
	 */
	private function meta_value( array $meta, $key ) {
		return isset( $meta[ $key ][0] ) ? $meta[ $key ][0] : '';
	}
}

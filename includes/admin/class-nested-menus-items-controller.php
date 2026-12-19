<?php
/**
 * Hands the Duplicate Menu screen the items of one menu.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The endpoint behind the item picker.
 *
 * The picker is fetched when a menu is opened rather than printed into the
 * screen with the rest of it. The screen lists every menu on the site, and a
 * site with several large menus would otherwise carry every item of every one
 * of them in the page whether or not anybody opened a single picker.
 *
 * @since 2.2.0
 */
final class Nested_Menus_Items_Controller implements Nested_Menus_Hookable {

	/**
	 * How many items one menu may send to the picker.
	 *
	 * The picker renders a checkbox per item, and past a certain size the
	 * browser, not the server, is what gives way. A menu larger than this can
	 * still be duplicated whole, which is the operation that made the screen
	 * worth having; it just cannot be picked through item by item.
	 *
	 * @since 2.2.0
	 * @var int
	 */
	const MAX_ITEMS = 2000;

	/**
	 * What the browser posted.
	 *
	 * @since 2.2.0
	 * @var Nested_Menus_Bulk_Request
	 */
	private $request;

	/**
	 * Menu reads.
	 *
	 * @since 2.2.0
	 * @var Nested_Menus_Menu_Repository
	 */
	private $menus;

	/**
	 * The order items are listed in.
	 *
	 * @since 2.2.0
	 * @var Nested_Menus_Menu_Item_Order
	 */
	private $order;

	/**
	 * Selection questions.
	 *
	 * @since 2.2.0
	 * @var Nested_Menus_Item_Selection
	 */
	private $selection;

	/**
	 * Constructor.
	 *
	 * @since 2.2.0
	 *
	 * @param Nested_Menus_Bulk_Request    $request   What the browser posted.
	 * @param Nested_Menus_Menu_Repository $menus     Menu reads.
	 * @param Nested_Menus_Menu_Item_Order $order     The order items are listed in.
	 * @param Nested_Menus_Item_Selection  $selection Selection questions.
	 */
	public function __construct(
		Nested_Menus_Bulk_Request $request,
		Nested_Menus_Menu_Repository $menus,
		Nested_Menus_Menu_Item_Order $order,
		Nested_Menus_Item_Selection $selection
	) {
		$this->request   = $request;
		$this->menus     = $menus;
		$this->order     = $order;
		$this->selection = $selection;
	}

	/**
	 * Registers the admin hooks.
	 *
	 * @since 2.2.0
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'wp_ajax_nstm_menu_items', array( $this, 'items' ) );
	}

	/**
	 * Sends one menu's items, in display order, each with its depth.
	 *
	 * @since 2.2.0
	 *
	 * @return void
	 */
	public function items() {
		if ( ! $this->request->is_authorised() ) {
			wp_send_json_error(
				array( 'message' => __( 'You are not allowed to edit menus.', 'menuweave' ) ),
				403
			);
		}

		$menu_id = $this->menus->find_menu_id( $this->request->source_menu_id() );

		if ( $menu_id < 1 ) {
			wp_send_json_error( array( 'message' => __( 'That menu no longer exists.', 'menuweave' ) ) );
		}

		$ordered = $this->order->for_menu( $menu_id );

		if ( count( $ordered ) > self::MAX_ITEMS ) {
			wp_send_json_error(
				array(
					'message' => sprintf(
						/* translators: %s: the largest number of items the picker handles. */
						__( 'This menu has too many items to pick through one by one. Menus of up to %s items can be selected from; this one can still be duplicated whole.', 'menuweave' ),
						number_format_i18n( self::MAX_ITEMS )
					),
				)
			);
		}

		wp_send_json_success( array( 'items' => $this->describe( $menu_id, $ordered ) ) );
	}

	/**
	 * Describes each item for the picker.
	 *
	 * @since 2.2.0
	 *
	 * @param int   $menu_id Menu term ID.
	 * @param int[] $ordered Item IDs in display order, parents before children.
	 * @return array One entry per item, with its ID, title and depth.
	 */
	private function describe( $menu_id, array $ordered ) {
		$parents = $this->selection->parents( $menu_id );
		$titles  = $this->selection->titles( $menu_id );
		$depths  = array();
		$items   = array();

		foreach ( $ordered as $item_id ) {
			$item_id = (int) $item_id;
			$parent  = isset( $parents[ $item_id ] ) ? (int) $parents[ $item_id ] : 0;

			/*
			 * Parents come before their children, so a parent's depth is always
			 * settled by the time a child asks for it. An item whose parent is
			 * missing from the map reads as top level, which is how every other
			 * part of the plugin treats a damaged parent reference.
			 */
			$depths[ $item_id ] = isset( $depths[ $parent ] ) ? $depths[ $parent ] + 1 : 0;

			$items[] = array(
				'id'    => $item_id,
				'title' => isset( $titles[ $item_id ] ) ? $titles[ $item_id ] : '',
				'depth' => $depths[ $item_id ],
			);
		}

		return $items;
	}
}

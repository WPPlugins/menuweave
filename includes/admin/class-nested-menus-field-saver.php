<?php
/**
 * Validates and stores the nested menu dropdown.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles the save half of the menu item field.
 *
 * Each submission is checked three ways before anything is written: the nonce,
 * the user's capability, and whether the submitted value is a real menu.
 *
 * @since 2.0.0
 */
final class Nested_Menus_Field_Saver implements Nested_Menus_Hookable {

	/**
	 * Capability required to change a menu item's nested menu.
	 *
	 * @since 2.0.0
	 * @var string
	 */
	const CAPABILITY = 'edit_theme_options';

	/**
	 * Menu reads.
	 *
	 * @since 2.0.0
	 * @var Nested_Menus_Menu_Repository
	 */
	private $menus;

	/**
	 * Meta storage.
	 *
	 * @since 2.0.0
	 * @var Nested_Menus_Item_Meta
	 */
	private $meta;

	/**
	 * Input and nonce names.
	 *
	 * @since 2.0.0
	 * @var Nested_Menus_Field_Naming
	 */
	private $naming;

	/**
	 * Constructor.
	 *
	 * @since 2.0.0
	 *
	 * @param Nested_Menus_Menu_Repository $menus  Menu reads.
	 * @param Nested_Menus_Item_Meta       $meta   Meta storage.
	 * @param Nested_Menus_Field_Naming    $naming Input and nonce names.
	 */
	public function __construct(
		Nested_Menus_Menu_Repository $menus,
		Nested_Menus_Item_Meta $meta,
		Nested_Menus_Field_Naming $naming
	) {
		$this->menus  = $menus;
		$this->meta   = $meta;
		$this->naming = $naming;
	}

	/**
	 * Registers the admin hooks.
	 *
	 * @since 2.0.0
	 *
	 * @return void
	 */
	public function register_hooks() {
		/*
		 * Late, so that this plugin's value is the one left standing.
		 *
		 * An older copy of this plugin, from before the rename, writes the same
		 * meta from its own dropdown on the default priority. Both dropdowns
		 * are shown, only one of them is the one being used, and whichever
		 * writes last decides. Writing last means the dropdown marked MenuWeave
		 * is the one that takes effect, which is the one the editor tells
		 * people to use.
		 */
		add_action( 'wp_update_nav_menu_item', array( $this, 'save' ), 99, 2 );
	}

	/**
	 * Stores the nested menu chosen for one menu item.
	 *
	 * The hook also fires for menu items created programmatically and from the
	 * Customizer, where the field was never rendered. Those submissions carry no
	 * nonce and are ignored, so an existing value is not overwritten.
	 *
	 * @since 2.0.0
	 *
	 * @param int $menu_id         Term ID of the menu being saved.
	 * @param int $menu_item_db_id Post ID of the menu item being saved.
	 * @return void
	 */
	public function save( $menu_id, $menu_item_db_id ) {
		$menu_item_db_id = (int) $menu_item_db_id;

		if ( ! $this->is_valid_request( $menu_item_db_id ) ) {
			return;
		}

		$submitted = $this->submitted_menu_id( $menu_item_db_id );

		// A menu cannot be attached to itself, whatever was submitted.
		if ( $submitted === (int) $menu_id ) {
			$submitted = 0;
		}

		$this->meta->save( $menu_item_db_id, $this->menus->find_menu_id( $submitted ) );
	}

	/**
	 * Determines whether the submission is authentic and permitted.
	 *
	 * @since 2.0.0
	 *
	 * @param int $menu_item_db_id Post ID of the menu item being saved.
	 * @return bool True if the value may be saved.
	 */
	private function is_valid_request( $menu_item_db_id ) {
		if ( ! $this->has_valid_nonce( $menu_item_db_id ) ) {
			return false;
		}

		return current_user_can( self::CAPABILITY );
	}

	/**
	 * Determines whether the submission carries a nonce this plugin wrote.
	 *
	 * The form carries one nonce for the whole menu editor. Versions before
	 * 2.3.0 wrote one per menu item instead, and a form drawn by one of those
	 * and submitted after an upgrade would otherwise be rejected without
	 * explanation, so that older field is still accepted.
	 *
	 * @since 2.3.0
	 *
	 * @param int $menu_item_db_id Post ID of the menu item being saved.
	 * @return bool True when the request is authentic.
	 */
	private function has_valid_nonce( $menu_item_db_id ) {
		$form_nonce = $this->naming->form_nonce_name();

		if ( ! empty( $_POST[ $form_nonce ] ) ) {
			$nonce = sanitize_key( wp_unslash( $_POST[ $form_nonce ] ) );

			if ( wp_verify_nonce( $nonce, $this->naming->form_nonce_action() ) ) {
				return true;
			}
		}

		$item_nonce = $this->naming->nonce_name( $menu_item_db_id );

		if ( empty( $_POST[ $item_nonce ] ) ) {
			return false;
		}

		$nonce = sanitize_key( wp_unslash( $_POST[ $item_nonce ] ) );

		return (bool) wp_verify_nonce( $nonce, $this->naming->nonce_action( $menu_item_db_id ) );
	}

	/**
	 * Returns the submitted menu ID for one menu item.
	 *
	 * @since 2.0.0
	 *
	 * @param int $menu_item_db_id Post ID of the menu item being saved.
	 * @return int Submitted menu term ID, or 0.
	 */
	private function submitted_menu_id( $menu_item_db_id ) {
		$base = $this->naming->input_base();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in is_valid_request() before this runs.
		if ( isset( $_POST[ $base ][ $menu_item_db_id ] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in is_valid_request() before this runs.
			return absint( wp_unslash( $_POST[ $base ][ $menu_item_db_id ] ) );
		}

		/*
		 * Nothing under this plugin's own name means the form was drawn before
		 * 2.3.0, when the older name was used. It is read only when the current
		 * name is absent from the submission altogether: where both are present,
		 * the other one belongs to the older copy of this plugin and reading it
		 * would undo the very collision this name was introduced to end.
		 */
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in is_valid_request() before this runs.
		if ( isset( $_POST[ $base ] ) ) {
			return 0;
		}

		$legacy = $this->naming->legacy_input_base();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in is_valid_request() before this runs.
		if ( ! isset( $_POST[ $legacy ][ $menu_item_db_id ] ) ) {
			return 0;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in is_valid_request() before this runs.
		return absint( wp_unslash( $_POST[ $legacy ][ $menu_item_db_id ] ) );
	}
}

<?php
/**
 * Input and nonce names for the menu item field.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Single source of truth for the menu item field's names.
 *
 * The renderer writes these names and the saver reads them back, so keeping
 * them in one place prevents a rename leaving the two halves out of step.
 *
 * @since 2.0.0
 */
final class Nested_Menus_Field_Naming {

	/**
	 * Base name of the select, submitted as an array keyed by menu item ID.
	 *
	 * @since 2.0.0
	 * @var string
	 */
	const INPUT_BASE = 'nstm_menuweave_menu';

	/**
	 * Base name this plugin submitted under before 2.3.0.
	 *
	 * The older copy of this plugin, from before it was renamed, submits its
	 * own dropdown under this name. Two fields sharing one name is why the
	 * setting could not be saved while both were installed: a browser sends
	 * only the last of them, so whichever the person filled in was discarded
	 * before the request left the machine. The name above belongs to this
	 * plugin alone, which is what lets both arrive.
	 *
	 * Still read, so that a form drawn before an upgrade and submitted after
	 * one is not silently ignored.
	 *
	 * @since 2.3.0
	 * @var string
	 */
	const LEGACY_INPUT_BASE = 'nstm_nested_menu';

	/**
	 * Name of the one nonce field covering the whole menu editor form.
	 *
	 * @since 2.3.0
	 * @var string
	 */
	const FORM_NONCE_NAME = 'nstm_menu_nonce';

	/**
	 * Action of the one nonce field covering the whole menu editor form.
	 *
	 * @since 2.3.0
	 * @var string
	 */
	const FORM_NONCE_ACTION = 'nstm_save_menu_items';

	/**
	 * Returns the name of the nonce field covering the whole form.
	 *
	 * One field for the form rather than one per menu item. A nonce proves the
	 * request came from this person on this screen, which a single field says
	 * exactly as well as several hundred do; and PHP drops everything past
	 * max_input_vars, which is a thousand by default and which the menu editor
	 * already comes close to on a large menu without help.
	 *
	 * @since 2.3.0
	 *
	 * @return string Nonce field name.
	 */
	public function form_nonce_name() {
		return self::FORM_NONCE_NAME;
	}

	/**
	 * Returns the action of the nonce field covering the whole form.
	 *
	 * @since 2.3.0
	 *
	 * @return string Nonce action.
	 */
	public function form_nonce_action() {
		return self::FORM_NONCE_ACTION;
	}

	/**
	 * Returns the base input name used for the submitted array.
	 *
	 * @since 2.0.0
	 *
	 * @return string Input name.
	 */
	public function input_base() {
		return self::INPUT_BASE;
	}

	/**
	 * Returns the base input name used before 2.3.0.
	 *
	 * @since 2.3.0
	 *
	 * @return string Input name.
	 */
	public function legacy_input_base() {
		return self::LEGACY_INPUT_BASE;
	}

	/**
	 * Returns the select's name attribute for one menu item.
	 *
	 * @since 2.0.0
	 *
	 * @param int $item_id Menu item post ID.
	 * @return string Name attribute.
	 */
	public function input_name( $item_id ) {
		return self::INPUT_BASE . '[' . (int) $item_id . ']';
	}

	/**
	 * Returns the select's id attribute for one menu item.
	 *
	 * @since 2.0.0
	 *
	 * @param int $item_id Menu item post ID.
	 * @return string ID attribute.
	 */
	public function input_id( $item_id ) {
		// Distinct from the older copy's, so that two dropdowns on one screen
		// cannot share an id and leave a label pointing at the wrong one.
		return 'nstm-menuweave-menu-' . (int) $item_id;
	}

	/**
	 * Returns the nonce field name for one menu item.
	 *
	 * @since 2.0.0
	 *
	 * @param int $item_id Menu item post ID.
	 * @return string Nonce field name.
	 */
	public function nonce_name( $item_id ) {
		return 'nstm_nonce_' . (int) $item_id;
	}

	/**
	 * Returns the nonce action for one menu item.
	 *
	 * @since 2.0.0
	 *
	 * @param int $item_id Menu item post ID.
	 * @return string Nonce action.
	 */
	public function nonce_action( $item_id ) {
		return 'nstm_save_' . (int) $item_id;
	}
}

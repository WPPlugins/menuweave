<?php
/**
 * The bulk request the browser sent.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and vouches for what was posted to the duplication and deletion endpoints.
 *
 * Nothing here decides what to do or what to reply; it answers whether the
 * request may proceed and hands back its values already sanitised, so the
 * controllers are left with the sequence of the work alone.
 *
 * @since 2.2.0
 */
final class Nested_Menus_Bulk_Request {

	/**
	 * Capability required to duplicate or delete menu items.
	 *
	 * The capability core requires to edit menus at all.
	 *
	 * @since 2.1.0
	 * @var string
	 */
	const CAPABILITY = 'edit_theme_options';

	/**
	 * Nonce action shared by every endpoint.
	 *
	 * @since 2.1.0
	 * @var string
	 */
	const NONCE_ACTION = 'nstm_duplicate_menu';

	/**
	 * Most item IDs one request may select.
	 *
	 * A selection is sent as one string rather than a field per item, so
	 * max_input_vars cannot silently truncate it. That leaves the string itself
	 * as the only limit, and a ceiling here keeps a crafted request from
	 * turning into an unbounded loop. Well above any real menu.
	 *
	 * @since 2.2.0
	 * @var int
	 */
	const MAX_SELECTED = 10000;

	/**
	 * Determines whether the request is authentic and permitted.
	 *
	 * The nonce is checked without dying so the caller can answer in the same
	 * shape as every other failure.
	 *
	 * @since 2.1.0
	 *
	 * @return bool True if the request may proceed.
	 */
	public function is_authorised() {
		if ( ! check_ajax_referer( self::NONCE_ACTION, 'nonce', false ) ) {
			return false;
		}

		return current_user_can( self::CAPABILITY );
	}

	/**
	 * Returns the menu the browser asked to work on.
	 *
	 * @since 2.1.0
	 *
	 * @return int Menu term ID as posted, or 0.
	 */
	public function source_menu_id() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in is_authorised() before this runs.
		return isset( $_POST['source'] ) ? absint( wp_unslash( $_POST['source'] ) ) : 0;
	}

	/**
	 * Returns the name asked for the new menu.
	 *
	 * @since 2.1.0
	 *
	 * @return string The name, trimmed, or an empty string.
	 */
	public function menu_name() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in is_authorised() before this runs.
		if ( ! isset( $_POST['name'] ) ) {
			return '';
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in is_authorised() before this runs.
		return trim( sanitize_text_field( wp_unslash( $_POST['name'] ) ) );
	}

	/**
	 * Returns the menu items the browser ticked.
	 *
	 * Sent as one comma separated string rather than a field per item. A menu
	 * worth selecting from in bulk has more items than PHP's max_input_vars
	 * allows by default, and PHP drops the surplus without saying so, which
	 * would quietly act on part of a selection. One field cannot be truncated
	 * that way.
	 *
	 * Whether these IDs are items of the menu being worked on is not decided
	 * here. Nested_Menus_Item_Selection answers that from the menu itself.
	 *
	 * @since 2.2.0
	 *
	 * @return int[] The ticked item IDs, each appearing once. Empty when none
	 *               were sent, which the controllers read as the whole menu.
	 */
	public function selected_item_ids() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in is_authorised() before this runs.
		if ( ! isset( $_POST['items'] ) || ! is_string( $_POST['items'] ) ) {
			return array();
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in is_authorised() before this runs.
		$posted = explode( ',', sanitize_text_field( wp_unslash( $_POST['items'] ) ) );
		$ids    = array();

		foreach ( $posted as $candidate ) {
			$item_id = absint( trim( $candidate ) );

			if ( $item_id > 0 ) {
				$ids[ $item_id ] = true;
			}

			if ( count( $ids ) >= self::MAX_SELECTED ) {
				break;
			}
		}

		return array_keys( $ids );
	}

	/**
	 * Determines whether the browser confirmed a deletion.
	 *
	 * Deleting menu items cannot be undone, so the endpoint refuses to act on a
	 * request that does not say plainly that it meant to.
	 *
	 * @since 2.2.0
	 *
	 * @return bool True when the request carries the confirmation.
	 */
	public function is_confirmed() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in is_authorised() before this runs.
		return isset( $_POST['confirm'] ) && 'delete' === sanitize_key( wp_unslash( $_POST['confirm'] ) );
	}

	/**
	 * Returns the running job the browser wants continued.
	 *
	 * @since 2.1.0
	 *
	 * @return string The job ID, or an empty string.
	 */
	public function job_id() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in is_authorised() before this runs.
		return isset( $_POST['job'] ) ? sanitize_key( wp_unslash( $_POST['job'] ) ) : '';
	}
}

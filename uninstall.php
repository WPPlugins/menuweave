<?php
/**
 * Removes the data stored by MenuWeave.
 *
 * The plugin writes two things: the `_nstm_nested_menu_id` post meta on
 * individual nav menu items, and a transient per duplication or deletion that
 * is still running. Menus attached with a CSS class or a URL fragment store
 * nothing, so there is nothing to remove for those.
 *
 * Duplicated menus themselves are ordinary WordPress menus and are left alone,
 * the same way core leaves the menus you made by hand.
 *
 * @package MenuWeave
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/*
 * Hardcoded rather than loading the plugin, which would register its hooks
 * during uninstall. Keep in sync with Nested_Menus_Item_Meta::META_KEY.
 */
$nstm_meta_key = '_nstm_nested_menu_id';

/*
 * Keep in sync with Nested_Menus_Bulk_Job::TRANSIENT_PREFIX and
 * Nested_Menus_Rival_Copy::CACHE_KEY. The first expire within the hour on
 * their own; they are removed here so an uninstall leaves nothing behind.
 */
$nstm_transient_prefixes = array( 'nstm_duplicate_', 'nstm_rival_copy' );

/**
 * Removes the plugin's data from the current site.
 *
 * @param string   $meta_key          Post meta key to delete everywhere.
 * @param string[] $transient_prefixes Prefixes of the transients to delete.
 * @return void
 */
function nstm_uninstall_site( $meta_key, array $transient_prefixes ) {
	global $wpdb;

	delete_post_meta_by_key( $meta_key );

	foreach ( $transient_prefixes as $prefix ) {
		/*
		 * The wildcard in the middle is deliberate: it matches both
		 * _transient_<name> and _transient_timeout_<name>, which is the pair
		 * WordPress writes for every transient.
		 */
		$like = $wpdb->esc_like( '_transient_' ) . '%' . $wpdb->esc_like( $prefix ) . '%';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Transients have no bulk delete API, and this runs once on uninstall.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $like ) );
	}
}

if ( is_multisite() ) {
	$nstm_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $nstm_sites as $nstm_site_id ) {
		switch_to_blog( $nstm_site_id );
		nstm_uninstall_site( $nstm_meta_key, $nstm_transient_prefixes );
		restore_current_blog();
	}
} else {
	nstm_uninstall_site( $nstm_meta_key, $nstm_transient_prefixes );
}

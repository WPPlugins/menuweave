<?php
/**
 * Where the plugin's scripts and styles live, and which copy of them.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Addresses and cache-busting versions for the admin assets.
 *
 * The version is taken from the file itself rather than from the plugin
 * version. A browser caches a script against the exact URL it was fetched
 * from, so two builds that carry the same plugin version hand back the same
 * URL, and whoever loaded the first one keeps it. That is only a nuisance
 * while a version is being worked on, but the failure it produces is a nasty
 * one: new PHP answering an old script, which is the one combination neither
 * half was written for. Stamping the file's own modification time means the
 * address changes whenever the file does.
 *
 * @since 2.2.1
 */
final class Nested_Menus_Assets {

	/**
	 * Returns the public URL of a file shipped with the plugin.
	 *
	 * @since 2.2.1
	 *
	 * @param string $path Path within the plugin folder.
	 * @return string The URL.
	 */
	public static function url( $path ) {
		return plugins_url( $path, NSTM_PLUGIN_FILE );
	}

	/**
	 * Returns the cache-busting version for a file shipped with the plugin.
	 *
	 * The plugin version is kept in front of the timestamp, so what a browser
	 * asks for still says plainly which release it belongs to.
	 *
	 * @since 2.2.1
	 *
	 * @param string $path Path within the plugin folder.
	 * @return string Version string for wp_enqueue_script() and friends.
	 */
	public static function version( $path ) {
		$file     = NSTM_PLUGIN_DIR . $path;
		$modified = is_readable( $file ) ? filemtime( $file ) : false;

		return false === $modified ? NSTM_VERSION : NSTM_VERSION . '.' . $modified;
	}
}

<?php
/**
 * Plugin Name:       MenuWeave – Nested Menus & Menu Duplicator
 * Plugin URI:        https://wordpress.org/plugins/menuweave/
 * Description:       Attach any other WordPress menu as the sub-menu of a menu item, duplicate a whole menu in one click, and copy or delete menu items in bulk. Classic menus only; the block theme Navigation block is not supported.
 * Version:           2.3.1
 * Requires at least: 5.4
 * Requires PHP:      7.0
 * Author:            Md. Rakib Ullah
 * Author URI:        https://www.linkedin.com/in/rakib417/
 * Text Domain:       menuweave
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * Nesting is applied on the wp_get_nav_menu_items filter, which every
 * wp_nav_menu() call passes through. Block themes render navigation through
 * the Navigation block and the REST API instead, so nesting does not apply
 * there.
 */

/*
 * A second copy of this plugin, such as the older release from before it was
 * renamed to MenuWeave, would register the same menu item field a second time.
 * Both fields carry the same name, so whichever renders last decides what is
 * saved, and the one the person did not touch quietly clears the setting.
 *
 * Every declaration below is guarded by function_exists(). That is not
 * decoration: PHP declares an unconditional function at the top level of a
 * file while the file is being compiled, which is before any statement in it
 * runs. A plain early return would therefore never be reached, and the second
 * copy would end the request with a redeclaration error before it had the
 * chance to stand down. A declaration inside a condition is not treated that
 * way, so this one can.
 */
if ( ! function_exists( 'nstm_duplicate_copy_notice' ) ) {

	/**
	 * Warns that two copies of the plugin are active.
	 *
	 * @since 2.3.0
	 *
	 * @return void
	 */
	function nstm_duplicate_copy_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		echo '<div class="notice notice-error"><p>';
		echo esc_html__( 'Two copies of MenuWeave are active. Menu item settings cannot be saved reliably until one of them is deactivated: both add the same field to a menu item, and the one you did not fill in overwrites the one you did. Look for an older copy, which may be named "Nested Menus", on the Plugins screen.', 'menuweave' );
		echo '</p></div>';
	}
}

if ( defined( 'NSTM_VERSION' ) ) {
	if ( ! has_action( 'admin_notices', 'nstm_duplicate_copy_notice' ) ) {
		add_action( 'admin_notices', 'nstm_duplicate_copy_notice' );
	}

	return;
}

define( 'NSTM_VERSION', '2.3.1' );
define( 'NSTM_PLUGIN_FILE', __FILE__ );
define( 'NSTM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/*
 * Loaded on every request, because nesting is applied when a menu is displayed.
 */
require_once NSTM_PLUGIN_DIR . 'includes/interface-nested-menus-hookable.php';
require_once NSTM_PLUGIN_DIR . 'includes/interface-nested-menus-menu-source.php';
require_once NSTM_PLUGIN_DIR . 'includes/interface-nested-menus-menu-repository.php';
require_once NSTM_PLUGIN_DIR . 'includes/class-nested-menus-request-context.php';
require_once NSTM_PLUGIN_DIR . 'includes/class-nested-menus-wp-menu-repository.php';
require_once NSTM_PLUGIN_DIR . 'includes/class-nested-menus-item-meta.php';
require_once NSTM_PLUGIN_DIR . 'includes/sources/class-nested-menus-meta-source.php';
require_once NSTM_PLUGIN_DIR . 'includes/sources/class-nested-menus-class-source.php';
require_once NSTM_PLUGIN_DIR . 'includes/sources/class-nested-menus-url-source.php';
require_once NSTM_PLUGIN_DIR . 'includes/class-nested-menus-menu-resolver.php';
require_once NSTM_PLUGIN_DIR . 'includes/class-nested-menus-recursion-guard.php';
require_once NSTM_PLUGIN_DIR . 'includes/class-nested-menus-item-expander.php';
require_once NSTM_PLUGIN_DIR . 'includes/class-nested-menus-rival-copy.php';
require_once NSTM_PLUGIN_DIR . 'includes/class-nested-menus-menu-injector.php';
require_once NSTM_PLUGIN_DIR . 'includes/class-nested-menus-debug-panel.php';
require_once NSTM_PLUGIN_DIR . 'includes/class-nested-menus-plugin.php';

/*
 * The menu editor, the duplicate screen and the endpoints behind them. Nothing
 * here has anything to say on a page a visitor asks for, and a busy site pays
 * for every file it opens, so they are left unread outside the admin.
 * admin-ajax.php counts as the admin, which is where the bulk endpoints run.
 */
if ( is_admin() ) {
	require_once NSTM_PLUGIN_DIR . 'includes/interface-nested-menus-menu-writer.php';
	require_once NSTM_PLUGIN_DIR . 'includes/interface-nested-menus-copy-budget.php';
	require_once NSTM_PLUGIN_DIR . 'includes/class-nested-menus-wp-menu-writer.php';
	require_once NSTM_PLUGIN_DIR . 'includes/class-nested-menus-time-budget.php';
	require_once NSTM_PLUGIN_DIR . 'includes/class-nested-menus-menu-item-order.php';
	require_once NSTM_PLUGIN_DIR . 'includes/class-nested-menus-item-selection.php';
	require_once NSTM_PLUGIN_DIR . 'includes/class-nested-menus-item-cache.php';
	require_once NSTM_PLUGIN_DIR . 'includes/class-nested-menus-menu-duplicator.php';
	require_once NSTM_PLUGIN_DIR . 'includes/class-nested-menus-menu-item-remover.php';
	require_once NSTM_PLUGIN_DIR . 'includes/class-nested-menus-bulk-job.php';
	require_once NSTM_PLUGIN_DIR . 'includes/admin/class-nested-menus-assets.php';
	require_once NSTM_PLUGIN_DIR . 'includes/admin/class-nested-menus-conflict-notice.php';
	require_once NSTM_PLUGIN_DIR . 'includes/admin/class-nested-menus-field-naming.php';
	require_once NSTM_PLUGIN_DIR . 'includes/admin/class-nested-menus-field-renderer.php';
	require_once NSTM_PLUGIN_DIR . 'includes/admin/class-nested-menus-field-saver.php';
	require_once NSTM_PLUGIN_DIR . 'includes/admin/class-nested-menus-bulk-request.php';
	require_once NSTM_PLUGIN_DIR . 'includes/admin/class-nested-menus-items-controller.php';
	require_once NSTM_PLUGIN_DIR . 'includes/admin/class-nested-menus-duplicate-controller.php';
	require_once NSTM_PLUGIN_DIR . 'includes/admin/class-nested-menus-delete-controller.php';
	require_once NSTM_PLUGIN_DIR . 'includes/admin/class-nested-menus-duplicate-page.php';
}

if ( ! function_exists( 'nstm_bootstrap' ) ) {

	/**
	 * Boots the plugin.
	 *
	 * Declared inside a condition for the reason given above: an unconditional
	 * declaration is made when the file is compiled, and a second copy of the
	 * plugin would then end the request before it could stand down.
	 *
	 * @since 1.0.0
	 *
	 * @return Nested_Menus_Plugin
	 */
	function nstm_bootstrap() {
		static $plugin = null;

		if ( null === $plugin ) {
			$plugin = Nested_Menus_Plugin::create();
			$plugin->register_hooks();
		}

		return $plugin;
	}
}

nstm_bootstrap();

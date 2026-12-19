<?php
/**
 * Opt-in diagnostics panel.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reports what the plugin resolves, for diagnosing a menu that is not nesting.
 *
 * Inactive unless NSTM_DEBUG is defined, and then only for administrators who
 * request it, because it reads and expands every menu on the site.
 *
 * @since 1.2.0
 */
final class Nested_Menus_Debug_Panel implements Nested_Menus_Hookable {

	/**
	 * Capability required to view the panel.
	 *
	 * @since 1.2.0
	 * @var string
	 */
	const CAPABILITY = 'manage_options';

	/**
	 * Query argument that opens the panel.
	 *
	 * @since 1.2.0
	 * @var string
	 */
	const QUERY_ARG = 'nstm_debug';

	/**
	 * Menu reads.
	 *
	 * @since 2.0.0
	 * @var Nested_Menus_Menu_Repository
	 */
	private $menus;

	/**
	 * Nested menu lookup, so the panel reports what the plugin actually resolves.
	 *
	 * @since 2.0.0
	 * @var Nested_Menus_Menu_Resolver
	 */
	private $resolver;

	/**
	 * Constructor.
	 *
	 * @since 2.0.0
	 *
	 * @param Nested_Menus_Menu_Repository $menus    Menu reads.
	 * @param Nested_Menus_Menu_Resolver   $resolver Nested menu lookup.
	 */
	public function __construct( Nested_Menus_Menu_Repository $menus, Nested_Menus_Menu_Resolver $resolver ) {
		$this->menus    = $menus;
		$this->resolver = $resolver;
	}

	/**
	 * Registers the front end hooks.
	 *
	 * @since 2.0.0
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'wp_footer', array( $this, 'render' ), 999 );
	}

	/**
	 * Outputs the panel when it has been requested.
	 *
	 * @since 1.2.0
	 *
	 * @return void
	 */
	public function render() {
		if ( ! $this->is_requested() ) {
			return;
		}

		echo '<div class="nstm-debug" style="position:fixed;bottom:0;left:0;right:0;z-index:99999;background:#1d2327;color:#f0f0f1;font:12px/1.6 monospace;padding:16px;max-height:45vh;overflow:auto;">';
		echo '<strong>' . esc_html__( 'MenuWeave debug', 'menuweave' ) . '</strong><br /><br />';

		printf(
			/* translators: %s: WordPress version number. */
			esc_html__( 'WordPress version: %s', 'menuweave' ),
			esc_html( get_bloginfo( 'version' ) )
		);
		echo '<br /><br />';

		$this->render_menu_list();
		$this->render_attachments();

		echo '</div>';
	}

	/**
	 * Determines whether an administrator has requested the panel.
	 *
	 * @since 1.2.0
	 *
	 * @return bool True if the panel should be rendered.
	 */
	private function is_requested() {
		if ( ! defined( 'NSTM_DEBUG' ) || ! NSTM_DEBUG ) {
			return false;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only diagnostic, gated on a capability below.
		$requested = isset( $_GET[ self::QUERY_ARG ] ) ? sanitize_text_field( wp_unslash( $_GET[ self::QUERY_ARG ] ) ) : '';

		if ( '' === $requested || '0' === $requested ) {
			return false;
		}

		return current_user_can( self::CAPABILITY );
	}

	/**
	 * Lists every menu with the ID and slug that can be used to attach it.
	 *
	 * @since 1.2.0
	 *
	 * @return void
	 */
	private function render_menu_list() {
		echo esc_html__( 'Registered menus:', 'menuweave' ) . '<br />';

		foreach ( $this->menus->get_menus() as $menu ) {
			printf(
				'&nbsp;&nbsp;ID %1$d &mdash; %2$s (slug: %3$s, %4$d items)<br />',
				(int) $menu->term_id,
				esc_html( $menu->name ),
				esc_html( $menu->slug ),
				(int) $menu->count
			);
		}
	}

	/**
	 * Lists the items the plugin resolves a nested menu for.
	 *
	 * Menus are read through the normal filter, so injected items are listed
	 * alongside the items that were configured in the editor.
	 *
	 * @since 1.2.0
	 *
	 * @return void
	 */
	private function render_attachments() {
		echo '<br />' . esc_html__( 'Items with a nested menu attached:', 'menuweave' ) . '<br />';

		$found = false;

		foreach ( $this->menus->get_menus() as $menu ) {
			foreach ( $this->menus->get_items( $menu->term_id ) as $item ) {
				$nested_id = $this->resolver->resolve( $item );

				if ( $nested_id < 1 ) {
					continue;
				}

				$found = true;

				printf(
					'&nbsp;&nbsp;[%1$s] item #%2$d "%3$s" &rarr; menu %4$d | url: %5$s | classes: %6$s<br />',
					esc_html( $menu->name ),
					(int) $item->ID,
					esc_html( $item->title ),
					(int) $nested_id,
					esc_html( isset( $item->url ) ? $item->url : '' ),
					esc_html( implode( ' ', (array) $item->classes ) )
				);
			}
		}

		if ( ! $found ) {
			echo '&nbsp;&nbsp;<span style="color:#f0a">';
			echo esc_html__( 'Nothing found. No item has a dropdown value, a nested-menu-* class, or a # URL that resolves to an existing menu.', 'menuweave' );
			echo '</span><br />';
		}
	}
}

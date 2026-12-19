<?php
/**
 * Explains the other plugin adding the same menu item setting.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Says, on the menu editor, why the nesting dropdown appears twice.
 *
 * The setting itself saves correctly whichever plugins are installed, because
 * this one's field carries its own name and is written last. What it cannot do
 * is make the other dropdown disappear, so it explains it instead: which
 * plugin the second one belongs to, and which of the two to use.
 *
 * @since 2.3.0
 */
final class Nested_Menus_Conflict_Notice implements Nested_Menus_Hookable {

	/**
	 * Conflict detection.
	 *
	 * @since 2.3.0
	 * @var Nested_Menus_Rival_Copy
	 */
	private $conflict;

	/**
	 * Constructor.
	 *
	 * @since 2.3.0
	 *
	 * @param Nested_Menus_Rival_Copy $conflict Conflict detection.
	 */
	public function __construct( Nested_Menus_Rival_Copy $conflict ) {
		$this->conflict = $conflict;
	}

	/**
	 * Registers the admin hooks.
	 *
	 * @since 2.3.0
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'admin_notices', array( $this, 'render' ) );
	}

	/**
	 * Shows the warning on the menu editor, when there is one to show.
	 *
	 * @since 2.3.0
	 *
	 * @global string $pagenow Current admin page.
	 *
	 * @return void
	 */
	public function render() {
		global $pagenow;

		if ( 'nav-menus.php' !== $pagenow || ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}

		$hidden  = $this->conflict->stood_down();
		$showing = $this->conflict->rivals();

		if ( empty( $hidden ) && empty( $showing ) ) {
			return;
		}

		echo '<div class="notice notice-warning"><p><strong>';
		echo esc_html__( 'MenuWeave: an older copy of this plugin is still active.', 'menuweave' );
		echo '</strong></p><p>';

		if ( ! empty( $hidden ) ) {
			printf(
				/* translators: %s: one or more plugin folder names. */
				esc_html__( 'It added a second "Load sub-items from menu" dropdown to every menu item, which is why the setting would not save, and inserted every nested menu a second time, which is why items appeared twice on the front end. MenuWeave has taken both out of the way for now. Deactivate %s on the Plugins screen to be rid of it properly.', 'menuweave' ),
				'<code>' . esc_html( implode( '</code>, <code>', $hidden ) ) . '</code>'
			);
		} else {
			printf(
				/* translators: %s: one or more plugin folder names. */
				esc_html__( 'Each menu item shows "Load sub-items from menu" twice, once from MenuWeave and once from %s. Use the one marked MenuWeave; it is the one that is saved. Deactivate the other plugin on the Plugins screen to remove the second dropdown.', 'menuweave' ),
				'<code>' . esc_html( implode( '</code>, <code>', $showing ) ) . '</code>'
			);
		}

		echo '</p></div>';
	}
}

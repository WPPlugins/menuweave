<?php
/**
 * Renders the nested menu dropdown in the menu editor.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The "Load sub-items from menu" control on each menu item.
 *
 * @since 2.0.0
 */
final class Nested_Menus_Field_Renderer implements Nested_Menus_Hookable {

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
	 * Whether the form's nonce has been printed yet.
	 *
	 * @since 2.3.0
	 * @var bool
	 */
	private $nonce_printed = false;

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
	 * @since 2.0.0
	 *
	 * @param Nested_Menus_Menu_Repository $menus  Menu reads.
	 * @param Nested_Menus_Item_Meta       $meta   Meta storage.
	 * @param Nested_Menus_Field_Naming    $naming   Input and nonce names.
	 * @param Nested_Menus_Rival_Copy      $conflict Conflict detection.
	 */
	public function __construct(
		Nested_Menus_Menu_Repository $menus,
		Nested_Menus_Item_Meta $meta,
		Nested_Menus_Field_Naming $naming,
		Nested_Menus_Rival_Copy $conflict
	) {
		$this->menus    = $menus;
		$this->meta     = $meta;
		$this->naming   = $naming;
		$this->conflict = $conflict;
	}

	/**
	 * Registers the admin hooks.
	 *
	 * @since 2.0.0
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'wp_nav_menu_item_custom_fields', array( $this, 'render' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Loads the script that fills a dropdown when it is first used.
	 *
	 * @since 2.3.0
	 *
	 * @global int|string $nav_menu_selected_id Menu currently open in the editor.
	 *
	 * @param string $hook Hook suffix of the screen being loaded.
	 * @return void
	 */
	public function enqueue( $hook ) {
		global $nav_menu_selected_id;

		if ( 'nav-menus.php' !== $hook ) {
			return;
		}

		wp_enqueue_script(
			'nstm-menu-field',
			Nested_Menus_Assets::url( 'assets/js/menu-field.js' ),
			array( 'jquery' ),
			Nested_Menus_Assets::version( 'assets/js/menu-field.js' ),
			true
		);

		$choices = array();

		foreach ( $this->menus->get_menus() as $menu ) {
			if ( ! is_object( $menu ) || empty( $menu->term_id ) || (int) $menu->term_id === (int) $nav_menu_selected_id ) {
				continue;
			}

			$choices[] = array(
				'id'    => (int) $menu->term_id,
				'label' => sprintf(
					/* translators: 1: menu name, 2: menu term ID. */
					__( '%1$s (ID %2$d)', 'menuweave' ),
					isset( $menu->name ) ? $menu->name : '',
					(int) $menu->term_id
				),
			);
		}

		wp_localize_script( 'nstm-menu-field', 'nstmField', array( 'menus' => $choices ) );
	}

	/**
	 * Outputs the dropdown for one menu item.
	 *
	 * @since 2.0.0
	 *
	 * @param int     $item_id Menu item post ID.
	 * @param WP_Post $item    Menu item. Unused; the ID is sufficient.
	 * @return void
	 */
	public function render( $item_id, $item ) {
		$item_id  = (int) $item_id;
		$selected = $this->meta->get( $item_id );
		$input_id = $this->naming->input_id( $item_id );

		/*
		 * One nonce for the form, printed with the first item rather than with
		 * every one of them. See Nested_Menus_Field_Naming::form_nonce_name().
		 */
		if ( ! $this->nonce_printed ) {
			$this->nonce_printed = true;

			wp_nonce_field(
				$this->naming->form_nonce_action(),
				$this->naming->form_nonce_name(),
				false
			);
		}
		?>
		<p class="field-nested-menu description description-wide">
			<label for="<?php echo esc_attr( $input_id ); ?>">
				<strong>
					<?php
					/*
					 * Named only when something else puts an identical field on
					 * the same item. One dropdown needs no label saying whose
					 * it is; two do, and the person has to be able to tell
					 * which of them is the one that will be saved.
					 */
					if ( $this->conflict->exists() ) {
						esc_html_e( 'Load sub-items from menu (MenuWeave)', 'menuweave' );
					} else {
						esc_html_e( 'Load sub-items from menu', 'menuweave' );
					}
					?>
				</strong><br />
				<?php
				/*
				 * Only what this item is set to. The rest of the menus are put in
				 * by menu-field.js the first time the dropdown is used.
				 *
				 * A menu of several hundred items would otherwise carry a full copy
				 * of the site's menu list per item, which is tens of thousands of
				 * elements on the heaviest screen WordPress has, and enough on a
				 * large menu to take the browser tab down with it.
				 */
				?>
				<select
					id="<?php echo esc_attr( $input_id ); ?>"
					name="<?php echo esc_attr( $this->naming->input_name( $item_id ) ); ?>"
					class="widefat nstm-menu-field">
					<option value="0"><?php esc_html_e( '— None —', 'menuweave' ); ?></option>
					<?php if ( $selected > 0 ) : ?>
						<option value="<?php echo esc_attr( (string) $selected ); ?>" selected="selected">
							<?php echo esc_html( $this->label_for( $selected ) ); ?>
						</option>
					<?php endif; ?>
				</select>
			</label>
			<span class="description">
				<?php esc_html_e( 'That menu\'s items become the drop-down of this item on the front end.', 'menuweave' ); ?>
			</span>
		</p>
		<?php
	}

	/**
	 * Returns the label shown for a menu that is already chosen.
	 *
	 * @since 2.3.0
	 *
	 * @param int $menu_id Menu term ID.
	 * @return string The label, or the ID alone when the menu has gone.
	 */
	private function label_for( $menu_id ) {
		$menu_id = (int) $menu_id;

		foreach ( $this->menus->get_menus() as $menu ) {
			if ( is_object( $menu ) && (int) $menu->term_id === $menu_id ) {
				return sprintf(
					/* translators: 1: menu name, 2: menu term ID. */
					__( '%1$s (ID %2$d)', 'menuweave' ),
					isset( $menu->name ) ? $menu->name : '',
					$menu_id
				);
			}
		}

		/* translators: %d: menu term ID. */
		return sprintf( __( 'Menu %d (no longer exists)', 'menuweave' ), $menu_id );
	}
}

<?php
/**
 * The screen menus are duplicated from.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Appearance > Duplicate Menu.
 *
 * A screen of its own rather than a button on the menu editor: the editor
 * renders a form for every item, so on the large menus this feature exists for
 * it is already the slowest page in the admin, and core offers no reliable
 * place to hang a control on it.
 *
 * @since 2.1.0
 */
final class Nested_Menus_Duplicate_Page implements Nested_Menus_Hookable {

	/**
	 * Capability required to reach the screen.
	 *
	 * @since 2.1.0
	 * @var string
	 */
	const CAPABILITY = 'edit_theme_options';

	/**
	 * The screen's slug.
	 *
	 * @since 2.1.0
	 * @var string
	 */
	const SLUG = 'nstm-duplicate-menu';

	/**
	 * Menu reads.
	 *
	 * @since 2.1.0
	 * @var Nested_Menus_Menu_Repository
	 */
	private $menus;

	/**
	 * Hook suffix of the screen, once registered.
	 *
	 * @since 2.1.0
	 * @var string
	 */
	private $hook = '';

	/**
	 * Constructor.
	 *
	 * @since 2.1.0
	 *
	 * @param Nested_Menus_Menu_Repository $menus Menu reads.
	 */
	public function __construct( Nested_Menus_Menu_Repository $menus ) {
		$this->menus = $menus;
	}

	/**
	 * Registers the admin hooks.
	 *
	 * @since 2.1.0
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'admin_menu', array( $this, 'add_page' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Adds the screen under Appearance.
	 *
	 * @since 2.1.0
	 *
	 * @return void
	 */
	public function add_page() {
		$this->hook = (string) add_theme_page(
			__( 'Duplicate Menu', 'menuweave' ),
			__( 'Duplicate Menu', 'menuweave' ),
			self::CAPABILITY,
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * Loads the screen's script and stylesheet.
	 *
	 * @since 2.1.0
	 *
	 * @param string $hook Hook suffix of the screen being loaded.
	 * @return void
	 */
	public function enqueue( $hook ) {
		if ( '' === $this->hook || $hook !== $this->hook ) {
			return;
		}

		wp_enqueue_style(
			'nstm-duplicate',
			Nested_Menus_Assets::url( 'assets/css/duplicate.css' ),
			array(),
			Nested_Menus_Assets::version( 'assets/css/duplicate.css' )
		);

		wp_enqueue_script(
			'nstm-bulk',
			Nested_Menus_Assets::url( 'assets/js/bulk.js' ),
			array( 'jquery' ),
			Nested_Menus_Assets::version( 'assets/js/bulk.js' ),
			true
		);

		wp_enqueue_script(
			'nstm-duplicate',
			Nested_Menus_Assets::url( 'assets/js/duplicate.js' ),
			array( 'jquery', 'nstm-bulk' ),
			Nested_Menus_Assets::version( 'assets/js/duplicate.js' ),
			true
		);

		wp_localize_script(
			'nstm-duplicate',
			'nstmDuplicate',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( Nested_Menus_Bulk_Request::NONCE_ACTION ),
				'i18n'    => self::strings(),
			)
		);
	}

	/**
	 * The wording the two bulk screens share.
	 *
	 * The menu editor bar runs the same two jobs as this screen and so says the
	 * same things about them. Kept in one place rather than translated twice.
	 *
	 * @since 2.2.0
	 *
	 * @return array Keys to translated strings.
	 */
	public static function strings() {
		return array(
			'copying'        => __( 'Copying items…', 'menuweave' ),
			'deleting'       => __( 'Deleting items…', 'menuweave' ),
			'loading'        => __( 'Loading items…', 'menuweave' ),
			'needName'       => __( 'Enter a name for the new menu.', 'menuweave' ),
			/* translators: 1: items copied so far, 2: items in total. */
			'progress'       => __( 'Copied %1$s of %2$s items.', 'menuweave' ),
			/* translators: 1: items deleted so far, 2: items in total. */
			'deleteProgress' => __( 'Deleted %1$s of %2$s items.', 'menuweave' ),
			/* translators: %s: menu name. */
			'finished'       => __( 'Finished. %s is ready to edit.', 'menuweave' ),
			/* translators: %s: number of items deleted. */
			'deleted'        => __( 'Finished. %s items were deleted.', 'menuweave' ),
			/* translators: 1: items that could not be dealt with, 2: items in total, 3: the reason the first of them could not be. */
			'partial'        => __( '%1$s of %2$s items could not be dealt with. %3$s', 'menuweave' ),
			/* translators: %s: number of items ticked. */
			'selected'       => __( '%s selected', 'menuweave' ),
			'checking'       => __( 'Working out what would be deleted…', 'menuweave' ),
			/* translators: %s: number of items that would be deleted. */
			'confirmHead'    => __( 'These %s items will be deleted permanently. Nothing has been deleted yet. Check the list before going on.', 'menuweave' ),
			/* translators: %s: number of further items not named in the list. */
			'confirmMore'    => __( '…and %s more.', 'menuweave' ),
			/* translators: %s: number of items that would be deleted. */
			'confirmYes'     => __( 'Delete these %s items', 'menuweave' ),
			'confirmNo'      => __( 'Cancel', 'menuweave' ),
			'cancelled'      => __( 'Cancelled. Nothing was deleted.', 'menuweave' ),
			'editMenu'       => __( 'Edit the menu', 'menuweave' ),
			'failed'         => __( 'Something went wrong. Please try again.', 'menuweave' ),
			'leaving'        => __( 'This is still running. Leaving now will leave it half finished.', 'menuweave' ),
		);
	}

	/**
	 * Outputs the screen.
	 *
	 * @since 2.1.0
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to edit menus.', 'menuweave' ) );
		}

		$menus = $this->menus->get_menus();
		?>
		<div class="wrap nstm-duplicate">
			<h1><?php esc_html_e( 'Duplicate Menu', 'menuweave' ); ?></h1>
			<p class="description">
				<?php esc_html_e( 'Copy a menu, with every item and every level of nesting, into a new menu of its own. The original is left untouched.', 'menuweave' ); ?>
			</p>

			<?php if ( empty( $menus ) ) : ?>
				<p>
					<?php
					printf(
						/* translators: %s: link to the menu editor. */
						esc_html__( 'There are no menus to copy yet. %s', 'menuweave' ),
						sprintf(
							'<a href="%s">%s</a>',
							esc_url( admin_url( 'nav-menus.php' ) ),
							esc_html__( 'Create one first.', 'menuweave' )
						)
					);
					?>
				</p>
			<?php else : ?>
				<table class="widefat striped nstm-duplicate-table">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Menu', 'menuweave' ); ?></th>
							<th scope="col" class="nstm-col-count"><?php esc_html_e( 'Items', 'menuweave' ); ?></th>
							<th scope="col" class="nstm-col-action"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'menuweave' ); ?></span></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $menus as $menu ) : ?>
							<?php $this->render_row( $menu ); ?>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Outputs one menu's row and its hidden copy form.
	 *
	 * Core hands back WP_Term objects, but the menu list passes through filters
	 * other plugins may answer, so the row is skipped rather than insisted upon
	 * when something else arrives. The rest of the plugin reads menus the same
	 * forgiving way.
	 *
	 * @since 2.1.0
	 *
	 * @param object $menu The menu.
	 * @return void
	 */
	private function render_row( $menu ) {
		if ( ! is_object( $menu ) || empty( $menu->term_id ) ) {
			return;
		}

		$menu_id  = (int) $menu->term_id;
		$field_id = 'nstm-name-' . $menu_id;

		$name = isset( $menu->name ) ? (string) $menu->name : '';

		/* translators: %s: menu name. */
		$suggested = sprintf( __( '%s (copy)', 'menuweave' ), $name );
		?>
		<tr class="nstm-menu-row" data-menu="<?php echo esc_attr( (string) $menu_id ); ?>">
			<td>
				<strong><?php echo esc_html( $name ); ?></strong>
			</td>
			<td class="nstm-col-count"><?php echo esc_html( number_format_i18n( isset( $menu->count ) ? (int) $menu->count : 0 ) ); ?></td>
			<td class="nstm-col-action">
				<button type="button" class="button nstm-open" aria-expanded="false" aria-controls="<?php echo esc_attr( 'nstm-form-' . $menu_id ); ?>">
					<?php esc_html_e( 'Duplicate', 'menuweave' ); ?>
				</button>
			</td>
		</tr>
		<tr class="nstm-form-row" id="<?php echo esc_attr( 'nstm-form-' . $menu_id ); ?>" hidden>
			<td colspan="3">
				<div class="nstm-form">
					<fieldset class="nstm-scope">
						<legend class="screen-reader-text"><?php esc_html_e( 'What to act on', 'menuweave' ); ?></legend>
						<label>
							<input type="radio" class="nstm-scope-choice" name="<?php echo esc_attr( 'nstm-scope-' . $menu_id ); ?>" value="all" checked="checked" />
							<?php esc_html_e( 'The whole menu', 'menuweave' ); ?>
						</label>
						<label>
							<input type="radio" class="nstm-scope-choice" name="<?php echo esc_attr( 'nstm-scope-' . $menu_id ); ?>" value="some" />
							<?php esc_html_e( 'Choose items', 'menuweave' ); ?>
						</label>
					</fieldset>

					<div class="nstm-picker" hidden>
						<p class="nstm-picker-tools">
							<button type="button" class="button-link nstm-all"><?php esc_html_e( 'Select all', 'menuweave' ); ?></button>
							<button type="button" class="button-link nstm-none"><?php esc_html_e( 'Select none', 'menuweave' ); ?></button>
							<span class="nstm-count"></span>
						</p>
						<p class="description">
							<?php esc_html_e( 'Ticking an item ticks everything under it. If you delete an item but keep one of its children, that child moves up a level, as it does in the menu editor.', 'menuweave' ); ?>
						</p>
						<div class="nstm-picker-list"></div>
					</div>

					<label for="<?php echo esc_attr( $field_id ); ?>">
						<?php esc_html_e( 'Name for the new menu', 'menuweave' ); ?>
					</label>
					<input
						type="text"
						id="<?php echo esc_attr( $field_id ); ?>"
						class="regular-text nstm-name"
						value="<?php echo esc_attr( $suggested ); ?>"
						maxlength="200" />
					<button type="button" class="button button-primary nstm-start"><?php esc_html_e( 'Create copy', 'menuweave' ); ?></button>
					<button type="button" class="button nstm-delete" disabled="disabled"><?php esc_html_e( 'Delete selected', 'menuweave' ); ?></button>
					<button type="button" class="button-link nstm-cancel"><?php esc_html_e( 'Cancel', 'menuweave' ); ?></button>
					<p class="nstm-status" role="status" aria-live="polite"></p>
					<div class="nstm-progress" hidden><div class="nstm-progress-bar"></div></div>
				</div>
			</td>
		</tr>
		<?php
	}
}

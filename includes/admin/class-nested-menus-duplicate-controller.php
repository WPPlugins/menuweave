<?php
/**
 * Runs a duplication across the requests the browser makes.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The AJAX half of duplicating a menu.
 *
 * Two endpoints: one creates the new menu and works out what has to be copied,
 * the other copies the next slice. The browser calls the second until the copy
 * reports itself finished, which keeps a menu of any size inside the request
 * timeout without holding a connection open.
 *
 * @since 2.1.0
 */
final class Nested_Menus_Duplicate_Controller implements Nested_Menus_Hookable {

	/**
	 * What the browser posted.
	 *
	 * @since 2.1.0
	 * @var Nested_Menus_Bulk_Request
	 */
	private $request;

	/**
	 * Menu reads.
	 *
	 * @since 2.1.0
	 * @var Nested_Menus_Menu_Repository
	 */
	private $menus;

	/**
	 * Menu writes.
	 *
	 * @since 2.1.0
	 * @var Nested_Menus_Menu_Writer
	 */
	private $writer;

	/**
	 * The order items are copied in.
	 *
	 * @since 2.1.0
	 * @var Nested_Menus_Menu_Item_Order
	 */
	private $order;

	/**
	 * The copy itself.
	 *
	 * @since 2.1.0
	 * @var Nested_Menus_Menu_Duplicator
	 */
	private $duplicator;

	/**
	 * Progress storage.
	 *
	 * @since 2.1.0
	 * @var Nested_Menus_Bulk_Job
	 */
	private $jobs;

	/**
	 * Selection questions.
	 *
	 * @since 2.2.0
	 * @var Nested_Menus_Item_Selection
	 */
	private $selection;

	/**
	 * Constructor.
	 *
	 * @since 2.1.0
	 *
	 * @param Nested_Menus_Bulk_Request    $request    What the browser posted.
	 * @param Nested_Menus_Menu_Repository $menus      Menu reads.
	 * @param Nested_Menus_Menu_Writer     $writer     Menu writes.
	 * @param Nested_Menus_Menu_Item_Order $order      The order items are copied in.
	 * @param Nested_Menus_Menu_Duplicator $duplicator The copy itself.
	 * @param Nested_Menus_Bulk_Job        $jobs       Progress storage.
	 * @param Nested_Menus_Item_Selection  $selection  Selection questions.
	 */
	public function __construct(
		Nested_Menus_Bulk_Request $request,
		Nested_Menus_Menu_Repository $menus,
		Nested_Menus_Menu_Writer $writer,
		Nested_Menus_Menu_Item_Order $order,
		Nested_Menus_Menu_Duplicator $duplicator,
		Nested_Menus_Bulk_Job $jobs,
		Nested_Menus_Item_Selection $selection
	) {
		$this->request    = $request;
		$this->menus      = $menus;
		$this->writer     = $writer;
		$this->order      = $order;
		$this->duplicator = $duplicator;
		$this->jobs       = $jobs;
		$this->selection  = $selection;
	}

	/**
	 * Registers the admin hooks.
	 *
	 * @since 2.1.0
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'wp_ajax_nstm_duplicate_start', array( $this, 'start' ) );
		add_action( 'wp_ajax_nstm_duplicate_step', array( $this, 'step' ) );
	}

	/**
	 * Creates the new menu and plans the copy.
	 *
	 * The menu is created before any item is copied so it appears under
	 * Appearance > Menus straight away, rather than only once a copy of several
	 * hundred items has finished.
	 *
	 * @since 2.1.0
	 *
	 * @return void
	 */
	public function start() {
		if ( ! $this->request->is_authorised() ) {
			$this->refuse();
		}

		$source_id = $this->menus->find_menu_id( $this->request->source_menu_id() );

		if ( $source_id < 1 ) {
			$this->fail( __( 'That menu no longer exists.', 'menuweave' ) );
		}

		$name = $this->request->menu_name();

		if ( '' === $name ) {
			$this->fail( __( 'Enter a name for the new menu.', 'menuweave' ) );
		}

		if ( is_nav_menu( $name ) ) {
			$this->fail( __( 'A menu with that name already exists. Choose another name.', 'menuweave' ) );
		}

		$selected  = $this->request->selected_item_ids();
		$target_id = $this->writer->create_menu( $name );

		if ( $target_id < 1 ) {
			$this->fail( __( 'The new menu could not be created.', 'menuweave' ) );
		}

		$item_ids = $this->planned_items( $source_id, $selected );

		if ( empty( $item_ids ) ) {
			wp_send_json_success(
				$this->completion( $target_id, 0, 0, 0, $this->nothing_to_copy( $selected ) )
			);
		}

		wp_send_json_success(
			array(
				'job'    => $this->jobs->start(
					array(
						'target_id' => $target_id,
						'items'     => $item_ids,
						'copied'    => 0,
						'id_map'    => array(),
					)
				),
				'done'   => false,
				'copied' => 0,
				'total'  => count( $item_ids ),
				'menuId' => $target_id,
			)
		);
	}

	/**
	 * Returns the items to copy, in copy order.
	 *
	 * An empty selection means the whole menu, which is what the screen sends
	 * when nobody opened the item picker.
	 *
	 * @since 2.2.0
	 *
	 * @param int   $source_id Menu term ID being copied.
	 * @param int[] $selected  Item IDs the browser ticked, empty for all.
	 * @return int[] Item IDs, parents before children.
	 */
	private function planned_items( $source_id, array $selected ) {
		if ( empty( $selected ) ) {
			return $this->order->for_menu( $source_id );
		}

		// Read back from the menu itself, so an ID belonging to another menu
		// cannot be copied out of it by posting the right number.
		$belonging = $this->selection->belonging( $this->selection->parents( $source_id ), $selected );

		return $this->order->for_items( $source_id, $belonging );
	}

	/**
	 * Explains a copy that found nothing to do.
	 *
	 * @since 2.2.0
	 *
	 * @param int[] $selected Item IDs the browser ticked, empty for all.
	 * @return string The explanation.
	 */
	private function nothing_to_copy( array $selected ) {
		return empty( $selected )
			? __( 'The menu that was copied has no items in it.', 'menuweave' )
			: __( 'None of the items you chose are still in that menu.', 'menuweave' );
	}

	/**
	 * Copies the next slice of a running duplication.
	 *
	 * @since 2.1.0
	 *
	 * @return void
	 */
	public function step() {
		if ( ! $this->request->is_authorised() ) {
			$this->refuse();
		}

		$job_id = $this->request->job_id();
		$job    = $this->jobs->get( $job_id );

		if ( null === $job ) {
			$this->fail( __( 'This copy expired before it finished. Delete the part-copied menu and try again.', 'menuweave' ) );
		}

		$total = count( $job['items'] );

		// The whole remainder is offered; the copy takes what it has time for.
		$remaining = array_slice( $job['items'], (int) $job['copied'] );

		// Nothing left to copy: finish rather than ask the browser again.
		if ( empty( $remaining ) ) {
			$this->finish( $job_id, $job, $total );
		}

		$copy          = $this->duplicator->copy( (int) $job['target_id'], $remaining, $job['id_map'] );
		$job['id_map'] = $copy['id_map'];
		$job['copied'] = (int) $job['copied'] + (int) $copy['copied'];
		$job['failed'] = $this->tally( $job, 'failed' ) + (int) $copy['failed'];

		// Kept from the first request that reported one, so the reason the copy
		// started going wrong survives the requests that followed it.
		if ( '' === $this->reason( $job ) && '' !== (string) $copy['error'] ) {
			$job['error'] = (string) $copy['error'];
		}

		if ( $job['copied'] >= $total ) {
			$this->finish( $job_id, $job, $total );
		}

		$this->jobs->save( $job_id, $job );

		wp_send_json_success(
			array(
				'job'     => $job_id,
				'done'    => false,
				'copied'  => (int) $job['copied'],
				'created' => count( $job['id_map'] ),
				'total'   => $total,
			)
		);
	}

	/**
	 * Ends a copy and reports what it managed.
	 *
	 * @since 2.1.1
	 *
	 * @param string $job_id The job ID.
	 * @param array  $job    The job.
	 * @param int    $total  Items the copy set out to create.
	 * @return void
	 */
	private function finish( $job_id, array $job, $total ) {
		$this->jobs->finish( $job_id );

		wp_send_json_success(
			$this->completion(
				(int) $job['target_id'],
				count( $job['id_map'] ),
				$total,
				$this->tally( $job, 'failed' ),
				$this->reason( $job )
			)
		);
	}

	/**
	 * Reads a counter off a job.
	 *
	 * A job started before this version was installed carries neither counter,
	 * so both are read as absent rather than assumed present.
	 *
	 * @since 2.1.1
	 *
	 * @param array  $job The job.
	 * @param string $key Counter to read.
	 * @return int The count so far.
	 */
	private function tally( array $job, $key ) {
		return isset( $job[ $key ] ) ? (int) $job[ $key ] : 0;
	}

	/**
	 * Returns the first failure a job recorded.
	 *
	 * @since 2.1.1
	 *
	 * @param array $job The job.
	 * @return string The message, or an empty string when nothing failed.
	 */
	private function reason( array $job ) {
		return isset( $job['error'] ) ? (string) $job['error'] : '';
	}

	/**
	 * Builds the payload for a finished copy.
	 *
	 * @since 2.1.0
	 *
	 * @param int    $target_id Menu term ID that was copied into.
	 * @param int    $created   Items actually created.
	 * @param int    $total     Items the copy set out to create.
	 * @param int    $failed    Items that could not be created.
	 * @param string $error     Why the first of them could not be.
	 * @return array The payload.
	 */
	private function completion( $target_id, $created, $total, $failed = 0, $error = '' ) {
		$this->writer->recount_menu( (int) $target_id );

		return array(
			'done'    => true,
			'copied'  => (int) $total,
			'created' => (int) $created,
			'total'   => (int) $total,
			'failed'  => (int) $failed,
			'error'   => (string) $error,
			'menuId'  => (int) $target_id,
			'editUrl' => admin_url( 'nav-menus.php?action=edit&menu=' . (int) $target_id ),
		);
	}

	/**
	 * Ends the request with an explanation the screen can show.
	 *
	 * @since 2.1.0
	 *
	 * @param string $message What went wrong.
	 * @return void
	 */
	private function fail( $message ) {
		wp_send_json_error( array( 'message' => $message ) );
	}

	/**
	 * Ends the request because it was not authentic or not permitted.
	 *
	 * @since 2.1.0
	 *
	 * @return void
	 */
	private function refuse() {
		wp_send_json_error(
			array( 'message' => __( 'You are not allowed to duplicate menus.', 'menuweave' ) ),
			403
		);
	}
}

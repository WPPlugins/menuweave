<?php
/**
 * Runs a deletion across the requests the browser makes.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The AJAX half of deleting menu items in bulk.
 *
 * Two endpoints, as duplication has: one works out what is going and moves the
 * survivors out of the way, the other deletes the next slice. The browser calls
 * the second until the deletion reports itself finished.
 *
 * Nothing here is reversible, so the work is arranged so that a request dying
 * partway leaves the menu in a state that still makes sense: the survivors are
 * reattached before the first item is deleted, never after.
 *
 * @since 2.2.0
 */
final class Nested_Menus_Delete_Controller implements Nested_Menus_Hookable {

	/**
	 * How many of the doomed items are named back to the browser.
	 *
	 * @since 2.2.0
	 * @var int
	 */
	const PREVIEW_LIMIT = 200;

	/**
	 * What the browser posted.
	 *
	 * @since 2.2.0
	 * @var Nested_Menus_Bulk_Request
	 */
	private $request;

	/**
	 * Menu reads.
	 *
	 * @since 2.2.0
	 * @var Nested_Menus_Menu_Repository
	 */
	private $menus;

	/**
	 * Menu writes.
	 *
	 * @since 2.2.0
	 * @var Nested_Menus_Menu_Writer
	 */
	private $writer;

	/**
	 * The order items are listed in.
	 *
	 * @since 2.2.0
	 * @var Nested_Menus_Menu_Item_Order
	 */
	private $order;

	/**
	 * Selection questions.
	 *
	 * @since 2.2.0
	 * @var Nested_Menus_Item_Selection
	 */
	private $selection;

	/**
	 * The deletion itself.
	 *
	 * @since 2.2.0
	 * @var Nested_Menus_Menu_Item_Remover
	 */
	private $remover;

	/**
	 * Progress storage.
	 *
	 * @since 2.2.0
	 * @var Nested_Menus_Bulk_Job
	 */
	private $jobs;

	/**
	 * Constructor.
	 *
	 * @since 2.2.0
	 *
	 * @param Nested_Menus_Bulk_Request      $request   What the browser posted.
	 * @param Nested_Menus_Menu_Repository   $menus     Menu reads.
	 * @param Nested_Menus_Menu_Writer       $writer    Menu writes.
	 * @param Nested_Menus_Menu_Item_Order   $order     The order items are listed in.
	 * @param Nested_Menus_Item_Selection    $selection Selection questions.
	 * @param Nested_Menus_Menu_Item_Remover $remover   The deletion itself.
	 * @param Nested_Menus_Bulk_Job          $jobs      Progress storage.
	 */
	public function __construct(
		Nested_Menus_Bulk_Request $request,
		Nested_Menus_Menu_Repository $menus,
		Nested_Menus_Menu_Writer $writer,
		Nested_Menus_Menu_Item_Order $order,
		Nested_Menus_Item_Selection $selection,
		Nested_Menus_Menu_Item_Remover $remover,
		Nested_Menus_Bulk_Job $jobs
	) {
		$this->request   = $request;
		$this->menus     = $menus;
		$this->writer    = $writer;
		$this->order     = $order;
		$this->selection = $selection;
		$this->remover   = $remover;
		$this->jobs      = $jobs;
	}

	/**
	 * Registers the admin hooks.
	 *
	 * @since 2.2.0
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'wp_ajax_nstm_delete_start', array( $this, 'start' ) );
		add_action( 'wp_ajax_nstm_delete_step', array( $this, 'step' ) );
	}

	/**
	 * Works out exactly what would go, and deletes nothing.
	 *
	 * Nothing is removed and no parent is moved by this request. It answers with
	 * the items the selection actually resolves to, read back from the menu as it
	 * is stored, so that what is about to be deleted can be seen before it is.
	 * Abandoning the job at this point leaves the menu untouched.
	 *
	 * @since 2.2.0
	 *
	 * @return void
	 */
	public function start() {
		if ( ! $this->request->is_authorised() ) {
			$this->refuse();
		}

		$menu_id = $this->menus->find_menu_id( $this->request->source_menu_id() );

		if ( $menu_id < 1 ) {
			$this->fail( __( 'That menu no longer exists.', 'menuweave' ) );
		}

		$selected = $this->request->selected_item_ids();

		if ( empty( $selected ) ) {
			$this->fail( __( 'Choose the items to delete first.', 'menuweave' ) );
		}

		$parents = $this->selection->parents( $menu_id );
		$doomed  = $this->selection->belonging( $parents, $selected );

		if ( empty( $doomed ) ) {
			$this->fail( __( 'None of the items you chose are still in that menu.', 'menuweave' ) );
		}

		/*
		 * Deepest first, which is the copy order reversed. It keeps the menu
		 * readable at every point in between: a half finished deletion has lost
		 * whole branches rather than leaving parents without children.
		 */
		$ordered = array_reverse( $this->order->for_items( $menu_id, $doomed ) );

		wp_send_json_success(
			array(
				'job'     => $this->jobs->start(
					array(
						'menu_id' => $menu_id,
						'items'   => $ordered,
						'taken'   => 0,
						'deleted' => 0,
					)
				),
				'done'    => false,
				'deleted' => 0,
				'total'   => count( $ordered ),
				'preview' => $this->preview( $menu_id, $ordered ),
			)
		);
	}

	/**
	 * Names the items a deletion resolved to.
	 *
	 * Capped, because the point is to be read. A selection larger than this is
	 * reported by its count, which is itself the thing worth checking when it is
	 * that large.
	 *
	 * @since 2.2.0
	 *
	 * @param int   $menu_id Menu term ID.
	 * @param int[] $ordered Item IDs about to be deleted.
	 * @return array One entry per named item, with its ID and title.
	 */
	private function preview( $menu_id, array $ordered ) {
		$titles = $this->selection->titles( $menu_id );
		$named  = array();

		foreach ( array_slice( $ordered, 0, self::PREVIEW_LIMIT ) as $item_id ) {
			$named[] = array(
				'id'    => (int) $item_id,
				'title' => isset( $titles[ (int) $item_id ] ) ? $titles[ (int) $item_id ] : '',
			);
		}

		return $named;
	}

	/**
	 * Deletes the next slice of a running deletion.
	 *
	 * @since 2.2.0
	 *
	 * @return void
	 */
	public function step() {
		if ( ! $this->request->is_authorised() ) {
			$this->refuse();
		}

		// Nothing is deleted without the confirmation, on every request that
		// deletes rather than only on the first.
		if ( ! $this->request->is_confirmed() ) {
			$this->fail( __( 'The deletion was not confirmed, so nothing was deleted.', 'menuweave' ) );
		}

		$job_id = $this->request->job_id();
		$job    = $this->jobs->get( $job_id );

		if ( null === $job ) {
			$this->fail( __( 'This deletion expired before it finished. Check the menu and try again.', 'menuweave' ) );
		}

		$total     = count( $job['items'] );
		$remaining = array_slice( $job['items'], $this->tally( $job, 'taken' ) );

		/*
		 * The first request that deletes anything moves the survivors first, in
		 * full. A child that is being kept must never be left pointing at a
		 * parent that has gone: WordPress renders such an item at the top level
		 * rather than dropping it, so a deletion interrupted between the two
		 * halves would put items where nobody asked for them.
		 */
		if ( empty( $job['reparented'] ) ) {
			$this->remover->reparent(
				$this->selection->reparent_map( $this->selection->parents( (int) $job['menu_id'] ), $job['items'] )
			);

			$job['reparented'] = true;
			$this->jobs->save( $job_id, $job );
		}

		if ( empty( $remaining ) ) {
			$this->conclude( $job_id, $job, $total );
		}

		$removed = $this->remover->remove( $remaining );

		$job['taken']   = $this->tally( $job, 'taken' ) + (int) $removed['taken'];
		$job['deleted'] = $this->tally( $job, 'deleted' ) + (int) $removed['deleted'];
		$job['failed']  = $this->tally( $job, 'failed' ) + (int) $removed['failed'];

		if ( '' === $this->reason( $job ) && '' !== (string) $removed['error'] ) {
			$job['error'] = (string) $removed['error'];
		}

		if ( $job['taken'] >= $total ) {
			$this->conclude( $job_id, $job, $total );
		}

		$this->jobs->save( $job_id, $job );

		wp_send_json_success(
			array(
				'job'     => $job_id,
				'done'    => false,
				'deleted' => (int) $job['taken'],
				'total'   => $total,
			)
		);
	}

	/**
	 * Ends a deletion and reports what it managed.
	 *
	 * @since 2.2.0
	 *
	 * @param string $job_id The job ID.
	 * @param array  $job    The job.
	 * @param int    $total  Items the deletion set out to remove.
	 * @return void
	 */
	private function conclude( $job_id, array $job, $total ) {
		$this->jobs->finish( $job_id );

		// The count is deferred while deleting, as it is while copying, and a
		// request that was cut off never wrote it back.
		$this->writer->recount_menu( (int) $job['menu_id'] );

		wp_send_json_success(
			array(
				'done'    => true,
				'deleted' => $this->tally( $job, 'deleted' ),
				'total'   => (int) $total,
				'failed'  => $this->tally( $job, 'failed' ),
				'error'   => $this->reason( $job ),
				'menuId'  => (int) $job['menu_id'],
				'editUrl' => admin_url( 'nav-menus.php?action=edit&menu=' . (int) $job['menu_id'] ),
			)
		);
	}

	/**
	 * Reads a counter off a job.
	 *
	 * @since 2.2.0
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
	 * @since 2.2.0
	 *
	 * @param array $job The job.
	 * @return string The message, or an empty string when nothing failed.
	 */
	private function reason( array $job ) {
		return isset( $job['error'] ) ? (string) $job['error'] : '';
	}

	/**
	 * Ends the request with an explanation the screen can show.
	 *
	 * @since 2.2.0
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
	 * @since 2.2.0
	 *
	 * @return void
	 */
	private function refuse() {
		wp_send_json_error(
			array( 'message' => __( 'You are not allowed to delete menu items.', 'menuweave' ) ),
			403
		);
	}
}

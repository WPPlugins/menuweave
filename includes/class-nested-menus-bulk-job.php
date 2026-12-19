<?php
/**
 * The state of a bulk operation running across several requests.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stores what a duplication or a deletion has done so far.
 *
 * A large menu is worked through over several AJAX requests, so the planned
 * order, the position reached and whatever else the operation carries between
 * requests have to outlive each one. They are held in a transient rather than
 * an option: an abandoned job expires on its own instead of accumulating in the
 * options table.
 *
 * The store itself is indifferent to what an operation keeps in a job. It
 * supplies the owner and the ID, and insists only on the two fields every
 * resumable operation needs: who started it and what is left to work through.
 *
 * @since 2.2.0
 */
final class Nested_Menus_Bulk_Job {

	/**
	 * Prefix for the transient holding a job.
	 *
	 * Still says duplicate, though deletions are stored here too. The prefix is
	 * matched by uninstall.php and by jobs left running across an upgrade, so
	 * it is left as it was rather than stranding either.
	 *
	 * @since 2.1.0
	 * @var string
	 */
	const TRANSIENT_PREFIX = 'nstm_duplicate_';

	/**
	 * How long an untouched job survives, in seconds.
	 *
	 * Refreshed on every request, so this is the gap between them rather than
	 * the time the whole job is allowed to take.
	 *
	 * @since 2.1.0
	 * @var int
	 */
	const LIFETIME = HOUR_IN_SECONDS;

	/**
	 * Starts a job and returns its ID.
	 *
	 * @since 2.2.0
	 *
	 * @param array $job What the operation needs to resume. Must contain
	 *                   'items'; 'user_id' is supplied here.
	 * @return string The job ID.
	 */
	public function start( array $job ) {
		// sanitize_key() lowercases, so the ID is generated in the form it is
		// stored and compared in.
		$job_id = strtolower( wp_generate_password( 24, false ) );

		$job['user_id'] = get_current_user_id();
		$job['items']   = isset( $job['items'] ) ? array_map( 'intval', array_values( (array) $job['items'] ) ) : array();

		$this->save( $job_id, $job );

		return $job_id;
	}

	/**
	 * Returns a job, provided it belongs to the current user.
	 *
	 * A job ID is unguessable, but checking the owner as well keeps a leaked ID
	 * from letting one user drive another's job.
	 *
	 * @since 2.1.0
	 *
	 * @param string $job_id The job ID.
	 * @return array|null The job, or null when it is missing or not the caller's.
	 */
	public function get( $job_id ) {
		$job = get_transient( $this->transient_key( $job_id ) );

		if ( ! $this->is_intact( $job ) ) {
			return null;
		}

		if ( get_current_user_id() !== (int) $job['user_id'] ) {
			return null;
		}

		return $job;
	}

	/**
	 * Determines whether a stored job still holds everything it needs.
	 *
	 * A job comes back from a transient, which an object cache, a failed write
	 * or an upgrade partway through can leave in a shape this version does not
	 * expect. Reporting a damaged job as missing turns what would be a fatal
	 * error in the endpoint into the message the screen already shows for a job
	 * that expired.
	 *
	 * @since 2.1.0
	 *
	 * @param mixed $job Whatever the transient held.
	 * @return bool True when the job can be resumed.
	 */
	private function is_intact( $job ) {
		if ( ! is_array( $job ) ) {
			return false;
		}

		return isset( $job['user_id'] ) && isset( $job['items'] ) && is_array( $job['items'] );
	}

	/**
	 * Writes a job back, extending its lifetime.
	 *
	 * @since 2.1.0
	 *
	 * @param string $job_id The job ID.
	 * @param array  $job    The job.
	 * @return void
	 */
	public function save( $job_id, array $job ) {
		set_transient( $this->transient_key( $job_id ), $job, self::LIFETIME );
	}

	/**
	 * Discards a finished job.
	 *
	 * @since 2.1.0
	 *
	 * @param string $job_id The job ID.
	 * @return void
	 */
	public function finish( $job_id ) {
		delete_transient( $this->transient_key( $job_id ) );
	}

	/**
	 * Returns the transient key for a job ID.
	 *
	 * @since 2.1.0
	 *
	 * @param string $job_id The job ID.
	 * @return string The transient key.
	 */
	private function transient_key( $job_id ) {
		return self::TRANSIENT_PREFIX . sanitize_key( $job_id );
	}
}

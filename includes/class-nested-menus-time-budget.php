<?php
/**
 * How long a request may spend copying.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A share of whatever time the host allows this request.
 *
 * Copying a fixed number of items per request cannot suit every site: the same
 * count that finishes instantly on one host times out on another, and an item
 * pointing at a taxonomy term costs more to copy than a plain link. So nothing
 * is counted. The request copies for a share of the time limit the host itself
 * reports and stops, whether that came to five items or five hundred, which
 * makes a fast host finish in fewer round trips and a slow one stay inside its
 * timeout without either being configured.
 *
 * @since 2.1.0
 */
final class Nested_Menus_Time_Budget implements Nested_Menus_Copy_Budget {

	/**
	 * Share of the host's limit a request may spend.
	 *
	 * Half leaves the rest for loading WordPress, for the item being copied
	 * when the budget runs out, and for sending the response.
	 *
	 * @since 2.1.0
	 * @var float
	 */
	const SAFETY_SHARE = 0.5;

	/**
	 * Limit assumed when the host reports none, in seconds.
	 *
	 * A limit of 0 means unlimited, which is true of the CLI and of some
	 * hosts, but a web server or proxy in front of PHP usually cuts the request
	 * off anyway. PHP's own default is assumed rather than trusting the
	 * absence of a limit.
	 *
	 * @since 2.1.0
	 * @var int
	 */
	const ASSUMED_LIMIT = 30;

	/**
	 * Shortest budget a request may be given, in seconds.
	 *
	 * A host with a very low limit still has to make progress.
	 *
	 * @since 2.1.0
	 * @var float
	 */
	const MINIMUM = 1.0;

	/**
	 * Longest budget a request may be given, in seconds.
	 *
	 * PHP's own max_execution_time is generous on hosts that expect long admin
	 * requests, but it is not the only limit a request has to
	 * survive: nginx, a load balancer and PHP-FPM each cut a request off by the
	 * clock, and those limits are shorter and not readable from here. A request
	 * cut off mid-copy loses the response, so the browser is told nothing and
	 * the progress that request made is never recorded. Stopping well inside
	 * the shortest limit in common use costs a few more round trips and makes
	 * that impossible.
	 *
	 * @since 2.1.1
	 * @var float
	 */
	const MAXIMUM = 15.0;

	/**
	 * When the request being measured began.
	 *
	 * @since 2.1.0
	 * @var float
	 */
	private $started;

	/**
	 * Seconds this request may spend, worked out once.
	 *
	 * @since 2.1.0
	 * @var float|null
	 */
	private $seconds;

	/**
	 * Constructor.
	 *
	 * Measured from when the request arrived rather than from when copying
	 * began, because the host's limit covers loading WordPress too.
	 *
	 * @since 2.1.0
	 */
	public function __construct() {
		$this->started = isset( $_SERVER['REQUEST_TIME_FLOAT'] )
			? (float) $_SERVER['REQUEST_TIME_FLOAT']
			: microtime( true );
	}

	/**
	 * Determines whether there is room to copy another item.
	 *
	 * @since 2.1.0
	 *
	 * @return bool True while the request may keep going.
	 */
	public function has_time_left() {
		return ( microtime( true ) - $this->started ) < $this->seconds();
	}

	/**
	 * Returns the seconds this request may spend copying.
	 *
	 * @since 2.1.0
	 *
	 * @return float Seconds, never less than the minimum.
	 */
	private function seconds() {
		if ( null !== $this->seconds ) {
			return $this->seconds;
		}

		$limit = (int) ini_get( 'max_execution_time' );

		if ( $limit < 1 ) {
			$limit = self::ASSUMED_LIMIT;
		}

		/**
		 * Filters how long one request may spend copying menu items.
		 *
		 * Raise it on a host that allows long requests to finish a large copy
		 * in fewer round trips, or lower it if requests are being cut off.
		 *
		 * @since 2.1.0
		 *
		 * @param float $seconds Seconds this request may spend copying.
		 * @param int   $limit   The execution limit the host reports, in seconds.
		 */
		$seconds = (float) apply_filters(
			'nstm_duplicate_time_budget',
			min( $limit * self::SAFETY_SHARE, self::MAXIMUM ),
			$limit
		);

		$this->seconds = max( self::MINIMUM, $seconds );

		return $this->seconds;
	}
}

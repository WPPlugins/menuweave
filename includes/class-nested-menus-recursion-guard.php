<?php
/**
 * Loop and depth protection for nested menus.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tracks which menus are being expanded and how deep the nesting has gone.
 *
 * Expanding a menu re-enters the wp_get_nav_menu_items filter, so without this
 * a chain such as menu A inside menu B inside menu A would not terminate.
 *
 * @since 2.0.0
 */
final class Nested_Menus_Recursion_Guard {

	/**
	 * Levels of nesting allowed before expansion stops.
	 *
	 * @since 1.2.0
	 * @var int
	 */
	const DEFAULT_MAX_DEPTH = 5;

	/**
	 * Term IDs of the menus currently being expanded, outermost first.
	 *
	 * @since 2.0.0
	 * @var int[]
	 */
	private $stack = array();

	/**
	 * Depth limit before the nstm_max_depth filter is applied.
	 *
	 * @since 2.0.0
	 * @var int
	 */
	private $default_max_depth;

	/**
	 * Constructor.
	 *
	 * @since 2.0.0
	 *
	 * @param int $default_max_depth Depth limit before filtering.
	 */
	public function __construct( $default_max_depth = self::DEFAULT_MAX_DEPTH ) {
		$this->default_max_depth = (int) $default_max_depth;
	}

	/**
	 * Determines whether a menu is already being expanded further up the stack.
	 *
	 * @since 2.0.0
	 *
	 * @param int $menu_id Menu term ID.
	 * @return bool True if the menu is already being expanded.
	 */
	public function is_expanding( $menu_id ) {
		return in_array( (int) $menu_id, $this->stack, true );
	}

	/**
	 * Returns how many menus are currently being expanded.
	 *
	 * @since 2.0.1
	 *
	 * @return int Number of menus on the stack. 0 when none is being expanded.
	 */
	public function depth() {
		return count( $this->stack );
	}

	/**
	 * Determines whether nesting has reached the depth limit.
	 *
	 * @since 1.2.0
	 *
	 * @return bool True if no further nesting is allowed.
	 */
	public function is_at_max_depth() {
		return $this->depth() >= $this->max_depth();
	}

	/**
	 * Records a menu as being expanded.
	 *
	 * @since 2.0.0
	 *
	 * @param int $menu_id Menu term ID.
	 * @return void
	 */
	public function enter( $menu_id ) {
		$this->stack[] = (int) $menu_id;
	}

	/**
	 * Records the innermost menu as finished.
	 *
	 * @since 2.0.0
	 *
	 * @return void
	 */
	public function leave() {
		array_pop( $this->stack );
	}

	/**
	 * Returns the number of nesting levels allowed.
	 *
	 * @since 2.0.0
	 *
	 * @return int Depth limit.
	 */
	private function max_depth() {
		/**
		 * Filters how many levels of menu inside menu are allowed.
		 *
		 * @since 1.2.0
		 *
		 * @param int $max_depth Depth limit. Default 5.
		 */
		return (int) apply_filters( 'nstm_max_depth', $this->default_max_depth );
	}
}

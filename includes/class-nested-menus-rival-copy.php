<?php
/**
 * Finds and stands down a superseded copy of this plugin.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Detects an older copy of this plugin and takes its duplicated work away.
 *
 * This plugin was once called Nested Menus. An install still carrying that
 * older copy alongside this one has two plugins doing the same job from the
 * same setting: two identical dropdowns on every menu item, and the nested
 * menu inserted twice on the front end, so every item under it is shown twice.
 *
 * What is stood down is a copy of this same plugin, identified by its files
 * carrying this plugin's own private storage key, which nothing else has any
 * reason to hold. A plugin that adds a menu item field of its own, or filters
 * menu items for its own purposes, is left alone.
 *
 * Only hooks are removed, and only the two this plugin also uses. The older
 * copy is not deactivated, nothing is written to its data, and deactivating
 * this plugin puts everything back as it was.
 *
 * @since 2.3.0
 */
final class Nested_Menus_Rival_Copy implements Nested_Menus_Hookable {

	/**
	 * Hooks an older copy does the same work on.
	 *
	 * @since 2.3.0
	 * @var string[]
	 */
	const SHARED_HOOKS = array( 'wp_nav_menu_item_custom_fields', 'wp_get_nav_menu_items' );

	/**
	 * Where the result of the search is kept between requests.
	 *
	 * @since 2.3.0
	 * @var string
	 */
	const CACHE_KEY = 'nstm_rival_copy';

	/**
	 * Most files read while looking through another plugin.
	 *
	 * @since 2.3.0
	 * @var int
	 */
	const MAX_FILES = 150;

	/**
	 * Plugin folders found to be copies of this one, once looked for.
	 *
	 * @since 2.3.0
	 * @var string[]|null
	 */
	private $folders = null;

	/**
	 * Folders whose duplicated work has been taken off the hooks.
	 *
	 * @since 2.3.0
	 * @var string[]
	 */
	private $stood_down = array();

	/**
	 * Registers the hooks.
	 *
	 * On wp_loaded rather than admin_init, because the duplicated insertion
	 * happens when a menu is displayed, which is mostly not in the admin.
	 *
	 * @since 2.3.0
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'wp_loaded', array( $this, 'stand_down' ) );
	}

	/**
	 * Takes a superseded copy's duplicated work off the shared hooks.
	 *
	 * @since 2.3.0
	 *
	 * @return void
	 */
	public function stand_down() {
		/**
		 * Filters whether a superseded copy of this plugin is stood down.
		 *
		 * Return false to leave it working, in which case both dropdowns are
		 * shown and this plugin's own is labelled so the two can be told apart.
		 *
		 * @since 2.3.0
		 *
		 * @param bool $stand_down Whether to stand the older copy down. Default true.
		 */
		if ( ! apply_filters( 'nstm_hide_duplicate_field', true ) ) {
			return;
		}

		foreach ( $this->rival_callbacks() as $rival ) {
			remove_filter( $rival['hook'], $rival['function'], $rival['priority'] );

			if ( ! in_array( $rival['folder'], $this->stood_down, true ) ) {
				$this->stood_down[] = $rival['folder'];
			}
		}
	}

	/**
	 * Returns the folders whose duplicated work has been taken away.
	 *
	 * @since 2.3.0
	 *
	 * @return string[] Plugin folder names.
	 */
	public function stood_down() {
		return $this->stood_down;
	}

	/**
	 * Determines whether an older copy is still doing the same work.
	 *
	 * @since 2.3.0
	 *
	 * @return bool True when one is still on the hooks.
	 */
	public function exists() {
		return array() !== $this->rival_callbacks();
	}

	/**
	 * Returns the folder names of the copies found.
	 *
	 * @since 2.3.0
	 *
	 * @return string[] Plugin folder names, each appearing once.
	 */
	public function rivals() {
		$folders = array();

		foreach ( $this->rival_callbacks() as $rival ) {
			$folders[ $rival['folder'] ] = true;
		}

		return array_keys( $folders );
	}

	/**
	 * Returns every callback on a shared hook belonging to an older copy.
	 *
	 * Read afresh each time, because callbacks are removed between calls and
	 * the answer is meant to describe what is on the hooks now. Which folders
	 * are copies of this plugin is settled once per request, and once per
	 * change to the active plugins across requests.
	 *
	 * @since 2.3.0
	 *
	 * @global array $wp_filter Registered hooks.
	 *
	 * @return array One entry per callback, with its hook, function, priority
	 *               and plugin folder.
	 */
	private function rival_callbacks() {
		global $wp_filter;

		$folders = $this->rival_folders();

		if ( empty( $folders ) ) {
			return array();
		}

		$rivals = array();

		foreach ( self::SHARED_HOOKS as $hook ) {
			if ( ! isset( $wp_filter[ $hook ]->callbacks ) ) {
				continue;
			}

			foreach ( (array) $wp_filter[ $hook ]->callbacks as $priority => $registered ) {
				foreach ( (array) $registered as $entry ) {
					if ( ! isset( $entry['function'] ) ) {
						continue;
					}

					$file = $this->file_of( $entry['function'] );

					// Our own callbacks, which are the ones that should be there.
					if ( '' === $file || 0 === strpos( $file, NSTM_PLUGIN_DIR ) ) {
						continue;
					}

					$folder = $this->plugin_folder( $file );

					if ( '' === $folder || ! in_array( $folder, $folders, true ) ) {
						continue;
					}

					$rivals[] = array(
						'hook'     => $hook,
						'function' => $entry['function'],
						'priority' => (int) $priority,
						'folder'   => $folder,
					);
				}
			}
		}

		return $rivals;
	}

	/**
	 * Returns the plugin folders that are copies of this one.
	 *
	 * Finding out means reading through another plugin's files, which is far
	 * too much to do while displaying a page. It is done once and kept, and
	 * done again only when the list of active plugins changes.
	 *
	 * @since 2.3.0
	 *
	 * @return string[] Plugin folder names.
	 */
	private function rival_folders() {
		if ( null !== $this->folders ) {
			return $this->folders;
		}

		$active = (array) get_option( 'active_plugins', array() );
		$stamp  = md5( implode( '|', $active ) );
		$cached = get_transient( self::CACHE_KEY );

		if ( is_array( $cached ) && isset( $cached['for'], $cached['folders'] ) && $cached['for'] === $stamp && is_array( $cached['folders'] ) ) {
			$this->folders = $cached['folders'];

			return $this->folders;
		}

		$this->folders = $this->search( $active );

		set_transient(
			self::CACHE_KEY,
			array(
				'for'     => $stamp,
				'folders' => $this->folders,
			),
			DAY_IN_SECONDS
		);

		return $this->folders;
	}

	/**
	 * Looks through the active plugins for copies of this one.
	 *
	 * @since 2.3.0
	 *
	 * @param string[] $active Active plugin files, as stored by WordPress.
	 * @return string[] Plugin folder names.
	 */
	private function search( array $active ) {
		if ( ! defined( 'WP_PLUGIN_DIR' ) ) {
			return array();
		}

		$found = array();

		foreach ( $active as $plugin ) {
			$parts  = preg_split( '#[/\\\\]#', (string) $plugin );
			$folder = ( is_array( $parts ) && count( $parts ) > 1 ) ? (string) $parts[0] : '';
			$path   = WP_PLUGIN_DIR . '/' . $folder;

			if ( '' === $folder || isset( $found[ $folder ] ) || rtrim( NSTM_PLUGIN_DIR, '/\\' ) === $path ) {
				continue;
			}

			if ( $this->stores_our_setting( $path ) ) {
				$found[ $folder ] = true;
			}
		}

		return array_keys( $found );
	}

	/**
	 * Returns the file a callback was declared in.
	 *
	 * @since 2.3.0
	 *
	 * @param mixed $callback Anything add_action() accepts.
	 * @return string Absolute path, or an empty string when it cannot be told.
	 */
	private function file_of( $callback ) {
		try {
			if ( is_array( $callback ) && isset( $callback[0], $callback[1] ) ) {
				$class     = is_object( $callback[0] ) ? get_class( $callback[0] ) : (string) $callback[0];
				$reflected = new ReflectionMethod( $class, (string) $callback[1] );
			} elseif ( is_string( $callback ) && false !== strpos( $callback, '::' ) ) {
				$reflected = new ReflectionMethod( $callback );
			} elseif ( is_object( $callback ) && ! $callback instanceof Closure ) {
				$reflected = new ReflectionMethod( $callback, '__invoke' );
			} elseif ( is_string( $callback ) || $callback instanceof Closure ) {
				$reflected = new ReflectionFunction( $callback );
			} else {
				return '';
			}

			$file = $reflected->getFileName();

			return is_string( $file ) ? $file : '';
		} catch ( Exception $e ) {
			// A callback that cannot be reflected is one we cannot name, which
			// is no reason to stop looking at the rest.
			return '';
		}
	}

	/**
	 * Returns the plugin folder a file sits in.
	 *
	 * @since 2.3.0
	 *
	 * @param string $file Absolute path.
	 * @return string Folder name, or an empty string when it is not in a plugin.
	 */
	private function plugin_folder( $file ) {
		if ( ! defined( 'WP_PLUGIN_DIR' ) || 0 !== strpos( $file, WP_PLUGIN_DIR ) ) {
			return '';
		}

		$relative = ltrim( substr( $file, strlen( WP_PLUGIN_DIR ) ), '/\\' );
		$parts    = preg_split( '#[/\\\\]#', $relative );

		return ( is_array( $parts ) && count( $parts ) > 1 ) ? (string) $parts[0] : '';
	}

	/**
	 * Determines whether a folder holds code writing this plugin's setting.
	 *
	 * The storage key is looked for rather than the field name, because the key
	 * is a literal in every version this plugin has had while the field name is
	 * built from a constant in some of them.
	 *
	 * @since 2.3.0
	 *
	 * @param string $folder Absolute path of a directory to look through.
	 * @return bool True when the setting is written there.
	 */
	private function stores_our_setting( $folder ) {
		$read = 0;

		try {
			$files = new RecursiveIteratorIterator(
				new RecursiveDirectoryIterator( $folder, FilesystemIterator::SKIP_DOTS )
			);

			foreach ( $files as $file ) {
				if ( ! $file->isFile() || 'php' !== strtolower( $file->getExtension() ) ) {
					continue;
				}

				++$read;

				if ( $read > self::MAX_FILES ) {
					return false;
				}

				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading a local plugin file, not a remote resource.
				$contents = file_get_contents( $file->getPathname() );

				if ( is_string( $contents ) && false !== strpos( $contents, Nested_Menus_Item_Meta::META_KEY ) ) {
					return true;
				}
			}
		} catch ( Exception $e ) {
			return false;
		}

		return false;
	}
}

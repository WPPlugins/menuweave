<?php
/**
 * Builds the plugin's services and registers them with WordPress.
 *
 * @package MenuWeave
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Assembles the plugin.
 *
 * The only class that knows which concrete implementations are in use. Every
 * service receives its collaborators through its constructor.
 *
 * @since 2.0.0
 */
final class Nested_Menus_Plugin implements Nested_Menus_Hookable {

	/**
	 * Services to register.
	 *
	 * @since 2.0.0
	 * @var Nested_Menus_Hookable[]
	 */
	private $services;

	/**
	 * Constructor.
	 *
	 * @since 2.0.0
	 *
	 * @param Nested_Menus_Hookable[] $services Services to register.
	 */
	private function __construct( array $services ) {
		$this->services = $services;
	}

	/**
	 * Builds the plugin's services.
	 *
	 * @since 2.0.0
	 *
	 * @return Nested_Menus_Plugin
	 */
	public static function create() {
		$context = new Nested_Menus_Request_Context();
		$menus   = new Nested_Menus_Wp_Menu_Repository( $context );
		$meta    = new Nested_Menus_Item_Meta();
		$guard   = new Nested_Menus_Recursion_Guard();
		$rival   = new Nested_Menus_Rival_Copy();

		// Sources are tried in order: the dropdown, then a CSS class, then the
		// URL field.
		$resolver = new Nested_Menus_Menu_Resolver(
			array(
				new Nested_Menus_Meta_Source( $meta ),
				new Nested_Menus_Class_Source(),
				new Nested_Menus_Url_Source(),
			),
			$menus
		);

		/*
		 * The repository is a service in its own right because it listens for
		 * menus changing, so that what it remembered for the length of a request
		 * is dropped the moment a write makes it wrong.
		 */
		$services = array(
			$menus,
			$rival,
			new Nested_Menus_Menu_Injector(
				$context,
				$guard,
				new Nested_Menus_Item_Expander( $resolver, $menus, $guard )
			),
			new Nested_Menus_Debug_Panel( $menus, $resolver ),
		);

		if ( is_admin() ) {
			$services = array_merge( $services, self::admin_services( $menus, $meta, $rival ) );
		}

		return new self( $services );
	}

	/**
	 * Builds the services that only the admin has any use for.
	 *
	 * Their classes are not even read outside the admin, so nothing here may be
	 * named on a front end request.
	 *
	 * @since 2.2.1
	 *
	 * @param Nested_Menus_Menu_Repository $menus Menu reads.
	 * @param Nested_Menus_Item_Meta       $meta  Meta storage.
	 * @param Nested_Menus_Rival_Copy      $rival Superseded copy detection.
	 * @return Nested_Menus_Hookable[] Services to register.
	 */
	private static function admin_services( Nested_Menus_Menu_Repository $menus, Nested_Menus_Item_Meta $meta, Nested_Menus_Rival_Copy $rival ) {
		$writer = new Nested_Menus_Wp_Menu_Writer();

		// One request, one job store, one budget and one batch reader, shared by
		// every operation that runs across several requests.
		$request   = new Nested_Menus_Bulk_Request();
		$jobs      = new Nested_Menus_Bulk_Job();
		$budget    = new Nested_Menus_Time_Budget();
		$cache     = new Nested_Menus_Item_Cache();
		$order     = new Nested_Menus_Menu_Item_Order( $menus );
		$selection = new Nested_Menus_Item_Selection( $menus );
		$naming    = new Nested_Menus_Field_Naming();

		return array(
			new Nested_Menus_Conflict_Notice( $rival ),
			new Nested_Menus_Field_Renderer( $menus, $meta, $naming, $rival ),
			new Nested_Menus_Field_Saver( $menus, $meta, $naming ),
			new Nested_Menus_Duplicate_Page( $menus ),
			new Nested_Menus_Items_Controller( $request, $menus, $order, $selection ),
			new Nested_Menus_Duplicate_Controller(
				$request,
				$menus,
				$writer,
				$order,
				new Nested_Menus_Menu_Duplicator( $writer, $budget, $cache ),
				$jobs,
				$selection
			),
			new Nested_Menus_Delete_Controller(
				$request,
				$menus,
				$writer,
				$order,
				$selection,
				new Nested_Menus_Menu_Item_Remover( $writer, $budget, $cache ),
				$jobs
			),
		);
	}

	/**
	 * Registers every service with WordPress.
	 *
	 * @since 2.0.0
	 *
	 * @return void
	 */
	public function register_hooks() {
		foreach ( $this->services as $service ) {
			$service->register_hooks();
		}
	}
}

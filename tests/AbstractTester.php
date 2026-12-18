<?php

/**
 * @package ThemePlate
 */

namespace Tests;

use ThemePlate\Page\CommonInterface;
use ThemePlate\Page\Interfaces\PageInterface;
use ThemePlate\Page\Interfaces\SubMenuPageInterface;
use WP_UnitTestCase;

abstract class AbstractTester extends WP_UnitTestCase {
	use TestCommon;

	/** @var array<string, mixed> */
	protected array $get = array();


	public function set_up(): void {

		parent::set_up();

		$this->get = $_GET; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$this->reset_settings_errors();

	}


	public function tear_down(): void {

		$_GET = $this->get; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$this->reset_settings_errors();

		parent::tear_down();

	}


	private function reset_settings_errors(): void {

		global $wp_settings_errors;

		$wp_settings_errors = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		delete_transient( 'settings_errors' );

	}

	public function test_firing_setup_actually_add_hooks(): void {
		$page = $this->get_tested_instance( $this->default );

		$page->setup();

		$this->assertSame( 10, has_filter( 'allowed_options', array( $page, 'maybe_init_option' ) ) );
		$this->assertSame( 10, has_action( 'admin_menu', array( $page, 'menu' ) ) );
	}

	public function test_setup_matches_save_capability(): void {
		$this->default['config']['capability'] = 'edit_posts';
		$page                                  = $this->get_tested_instance( $this->default );

		$page->setup();

		$this->assertSame(
			'edit_posts',
			apply_filters( 'option_page_capability_' . $this->default['menu_slug'], 'manage_options' )
		);
	}


	public function test_setup_does_not_duplicate_capability_filter(): void {

		$page = $this->get_tested_instance( $this->default );

		$page->setup();
		$page->setup();

		global $wp_filter;

		$this->assertCount( 1, $wp_filter[ 'option_page_capability_' . $this->default['menu_slug'] ]->callbacks[10] );

	}


	/** @return array<string, array{string, array{menu_title?: string, menu_slug?: string}, string|null}> */
	public function for_slugs_wordpress_cannot_register(): array {
		return array(
			'title with no letters or digits'        => array( '!!!', array(), null ),
			'empty title'                            => array( '', array(), null ),
			'empty slug'                             => array( 'Theme Options', array(), '' ),
			'slug with no letters or digits'         => array( 'Theme Options', array(), '!!!' ),
			'zero slug'                              => array( 'Theme Options', array(), '0' ),
			'config slug with no letters or digits'  => array( 'Theme Options', array( 'menu_slug' => '!!!' ), null ),
			'config zero slug'                       => array( 'Theme Options', array( 'menu_slug' => '0' ), null ),
			'config title with no letters or digits' => array( 'Theme Options', array( 'menu_title' => '!!!' ), null ),
		);
	}


	/** @param array{menu_title?: string, menu_slug?: string} $config */
	private function get_page_with_slug( string $title, array $config, ?string $slug ): CommonInterface {

		$page = $this->get_tested_instance(
			array(
				'page_title' => $title,
				'config'     => $config,
			)
		);

		if ( null !== $slug && $page instanceof PageInterface ) {
			$page->slug( $slug );
		}

		return $page;

	}


	/**
	 * @param array{menu_title?: string, menu_slug?: string} $config
	 * @dataProvider for_slugs_wordpress_cannot_register
	 */
	public function test_setup_rejects_slug_before_adding_hooks( string $title, array $config, ?string $slug ): void {

		$page = $this->get_page_with_slug( $title, $config, $slug );

		try {
			$page->setup();
			$this->fail( 'setup() did not throw.' );
		} catch ( \InvalidArgumentException $exception ) {
			$this->assertStringContainsString( 'slug()', $exception->getMessage() );
		}

		$this->assertFalse( has_filter( 'allowed_options', array( $page, 'maybe_init_option' ) ) );
		$this->assertFalse( has_action( 'admin_menu', array( $page, 'menu' ) ) );
		$this->assertFalse( has_filter( 'option_page_capability_' ) );
		$this->assertFalse( has_filter( 'option_page_capability_0' ) );

	}


	/**
	 * @param array{menu_title?: string, menu_slug?: string} $config
	 * @dataProvider for_slugs_wordpress_cannot_register
	 */
	public function test_menu_rejects_slug_before_registering( string $title, array $config, ?string $slug ): void {

		global $menu, $submenu, $admin_page_hooks, $_registered_pages, $_parent_pages;

		$page   = $this->get_page_with_slug( $title, $config, $slug );
		$before = array( $menu, $submenu, $admin_page_hooks, $_registered_pages, $_parent_pages );

		wp_set_current_user( 1 );

		try {
			$page->menu();
			$this->fail( 'menu() did not throw.' );
		} catch ( \InvalidArgumentException $exception ) {
			$this->assertStringContainsString( 'slug()', $exception->getMessage() );
		}

		$this->assertSame( $before, array( $menu, $submenu, $admin_page_hooks, $_registered_pages, $_parent_pages ) );
		$this->assertSame( '', $page->get_hookname() );

	}


	public function test_setup_registers_after_rejected_slug_is_replaced(): void {

		$page = $this->get_page_with_slug( '!!!', array(), null );

		try {
			$page->setup();
			$this->fail( 'setup() did not throw.' );
		} catch ( \InvalidArgumentException ) {
			$this->assertInstanceOf( PageInterface::class, $page );
		}

		$slug = 'theme-options';

		$page->slug( $slug );
		$page->setup();

		$this->assertSame( 10, has_filter( 'allowed_options', array( $page, 'maybe_init_option' ) ) );
		$this->assertSame( 10, has_action( 'admin_menu', array( $page, 'menu' ) ) );
		$this->assertSame( 'manage_options', apply_filters( 'option_page_capability_' . $slug, 'edit_posts' ) );

		wp_set_current_user( 1 );
		do_action( 'admin_menu' );

		$this->assertSame( get_plugin_page_hookname( $slug, '' ), $page->get_hookname() );

	}


	/** @return array<string, array{string, string|null}> */
	public function for_titles_in_rejection_message(): array {
		return array(
			'plain title with an empty slug' => array( 'Theme Options', '' ),
			'title of markup only'           => array( '<b></b>', null ),
		);
	}


	/** @dataProvider for_titles_in_rejection_message */
	public function test_rejection_message_names_page_title_and_slug_method( string $title, ?string $slug ): void {

		$page = $this->get_page_with_slug( $title, array(), $slug );

		try {
			$page->setup();
			$this->fail( 'setup() did not throw.' );
		} catch ( \InvalidArgumentException $exception ) {
			$this->assertStringContainsString( '"' . $title . '"', $exception->getMessage() );
			$this->assertStringContainsString( 'slug()', $exception->getMessage() );
		}

	}


	public function test_create_uses_configured_capability_before_setup(): void {

		$this->default['config']['capability'] = 'edit_posts';
		$page                                  = $this->get_tested_instance( $this->default );
		$user_id                               = self::factory()->user->create( array( 'role' => 'editor' ) );

		wp_set_current_user( $user_id );
		ob_start();
		$page->create();
		$output = ob_get_clean();

		$this->assertIsString( $output );
		$this->assertStringContainsString( 'id="submit"', $output );

	}


	public function test_capability_is_fluent_and_updates_save_capability(): void {

		$page = $this->get_tested_instance( $this->default );

		$this->assertInstanceOf( \ThemePlate\Page\Interfaces\PageInterface::class, $page );
		$this->assertSame( $page, $page->capability( 'edit_posts' ) );
		$page->setup();
		$this->assertSame(
			'edit_posts',
			apply_filters( 'option_page_capability_' . $this->default['menu_slug'], 'manage_options' )
		);

	}


	public function test_title_is_fluent_and_updates_page_config(): void {

		$config = array();
		$page   = $this->get_tested_instance( $this->default );

		$this->assertInstanceOf( \ThemePlate\Page\Interfaces\PageInterface::class, $page );
		add_action(
			'themeplate_page_' . $this->default['menu_slug'] . '_load',
			static function ( string $hookname, array $loaded_config ) use ( &$config ): void {
				$config = $loaded_config;
			},
			10,
			2
		);

		$this->assertSame( $page, $page->title( 'Updated Title' ) );
		$page->load();

		$this->assertSame( 'Updated Title', $config['menu_title'] );

	}


	public function test_slug_is_fluent_and_updates_settings_group(): void {

		$page = $this->get_tested_instance( $this->default );

		$this->assertInstanceOf( \ThemePlate\Page\Interfaces\PageInterface::class, $page );
		$this->assertSame( $page, $page->slug( 'Updated Slug' ) );
		ob_start();
		$page->create();
		$output = ob_get_clean();

		$this->assertIsString( $output );
		$this->assertStringContainsString( "name='option_page' value='updated-slug'", $output );

	}


	public function test_position_is_fluent_and_updates_page_config(): void {

		$config = array();
		$page   = $this->get_tested_instance( $this->default );

		$this->assertInstanceOf( \ThemePlate\Page\Interfaces\PageInterface::class, $page );
		add_action(
			'themeplate_page_' . $this->default['menu_slug'] . '_load',
			static function ( string $hookname, array $loaded_config ) use ( &$config ): void {
				$config = $loaded_config;
			},
			10,
			2
		);

		$this->assertSame( $page, $page->position( 99 ) );
		$page->load();

		$this->assertSame( 99, $config['position'] );

	}

	/**
	 * @param array<string, array<int, string>> $options
	 * @dataProvider for_maybe_init_option
	 */
	public function test_maybe_init_option( array $options ): void {
		$page = $this->get_tested_instance( $this->default );

		$result = $page->maybe_init_option( $options );

		$this->assertArrayHasKey( $this->default['menu_slug'], $result );

		if ( array_key_exists( $this->default['menu_slug'], $options ) ) {
			$this->assertSame( $options, $result );
		}
	}

	/**
	 * @param array<string, string> $parameters
	 * @dataProvider for_correctly_fired_hooks_and_assigned_variables
	 */
	public function test_menu_method_registers_pages( array $parameters, string $option_group_name ): void {
		$parent_slug = $parameters['parent_slug'];

		unset( $parameters['parent_slug'] );

		$page = $this->get_tested_instance( $parameters );

		if ( '' !== $parent_slug && $page instanceof SubMenuPageInterface ) {
			$page->parent( $parent_slug );
		}

		wp_set_current_user( 1 );
		$page->menu();

		$menu_slug = $option_group_name;
		$hookname  = get_plugin_page_hookname( $menu_slug, $parent_slug );

		$this->assertSame( $hookname, $page->get_hookname() );
		$this->assertSame( 10, has_action( 'load-' . $hookname, array( $page, 'load' ) ) );
		$page->load();

		if ( empty( $parent_slug ) || 'options-general.php' !== $parent_slug ) {
			$this->assertSame( 10, has_action( 'admin_notices', array( $page, 'notices' ) ) );
		} else {
			$this->assertFalse( has_action( 'admin_notices', array( $page, 'notices' ) ) );
		}

		$this->assertSame( 1, did_action( 'themeplate_page_' . $menu_slug . '_load' ) );

		global $_registered_pages, $_parent_pages;

		$this->assertArrayHasKey( $hookname, $_registered_pages );
		$this->assertTrue( $_registered_pages[ $hookname ] );
		$this->assertArrayHasKey( $menu_slug, $_parent_pages );

		if ( '' === $parent_slug ) {
			$this->assertFalse( $_parent_pages[ $menu_slug ] );
		} else {
			$this->assertSame( $parent_slug, $_parent_pages[ $menu_slug ] );
		}
	}

	private function render_notices(): string {

		ob_start();
		( $this->get_tested_instance( $this->default ) )->notices();
		$output = ob_get_clean();

		$this->assertIsString( $output );

		return $output;

	}


	/** @param array<int, array<string, string>> $errors */
	private function simulate_save_redirect( array $errors ): void {

		set_transient( 'settings_errors', $errors, 30 );

		$_GET['settings-updated'] = 'true';

	}


	public function test_notices_renders_core_success_message_after_save(): void {

		$this->simulate_save_redirect(
			array(
				array(
					'setting' => 'general',
					'code'    => 'settings_updated',
					'message' => 'Settings saved.',
					'type'    => 'success',
				),
			)
		);

		$output = $this->render_notices();

		$this->assertStringContainsString( 'Settings saved.', $output );
		$this->assertStringNotContainsString( 'Settings updated.', $output );

	}


	public function test_notices_renders_error_queued_under_another_setting(): void {

		$this->simulate_save_redirect(
			array(
				array(
					'setting' => 'another_setting',
					'code'    => 'invalid_value',
					'message' => 'Invalid value rejected.',
					'type'    => 'error',
				),
			)
		);

		$output = $this->render_notices();

		$this->assertStringContainsString( 'Invalid value rejected.', $output );
		$this->assertStringNotContainsString( 'Settings saved.', $output );
		$this->assertStringNotContainsString( 'Settings updated.', $output );

	}


	public function test_notices_renders_nothing_with_empty_queue_after_save(): void {

		$this->simulate_save_redirect( array() );

		$this->assertSame( '', $this->render_notices() );

	}


	public function test_notices_renders_error_queued_in_same_request(): void {

		add_settings_error( $this->default['menu_slug'], 'invalid_value', 'Invalid value rejected.' );

		$this->assertStringContainsString( 'Invalid value rejected.', $this->render_notices() );

	}

	/**
	 * @param array<string, array<int, string|array<string, mixed>>> $parameters
	 * @dataProvider for_correctly_fired_hooks_and_assigned_variables
	 */
	public function test_create_method_layouts_pages( array $parameters, string $option_group_name ): void {
		add_action( 'themeplate_page_' . $option_group_name . '_content', function (): void {} );
		ob_start();
		( $this->get_tested_instance( $parameters ) )->create();
		ob_get_clean();

		$this->assertSame( 1, did_action( 'themeplate_page_' . $option_group_name . '_content' ) );
		$this->assertSame( 1, did_action( 'themeplate_settings_' . $option_group_name . '_after_title' ) );
		$this->assertSame( 1, did_action( 'themeplate_settings_' . $option_group_name . '_side' ) );
		$this->assertSame( 1, did_action( 'themeplate_settings_' . $option_group_name . '_normal' ) );
		$this->assertSame( 1, did_action( 'themeplate_settings_' . $option_group_name . '_advanced' ) );
	}
}

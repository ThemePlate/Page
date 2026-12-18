<?php

/**
 * @package ThemePlate
 */

namespace Tests;

use ThemePlate\Page\CommonInterface;
use ThemePlate\Page\MenuPage;

class MenuPageTest extends AbstractTester {
	protected function get_tested_instance( array $args ): CommonInterface {
		return ( new MenuPage( $args['page_title'] ) )->config( $args['config'] );
	}

	public function test_constructor_rejects_removed_config_argument(): void {
		$this->expectException( \ArgumentCountError::class );

		new MenuPage( 'Test', array( 'icon_url' => 'test' ) ); // @phpstan-ignore arguments.count
	}

	public function test_constructor_ignores_empty_removed_config_argument(): void {
		$page = new MenuPage( 'Test Page', array() ); // @phpstan-ignore arguments.count

		wp_set_current_user( 1 );
		$page->menu();

		$this->assertSame( 'toplevel_page_test-page', $page->get_hookname() );
	}

	public function test_config_ignores_unknown_keys(): void {
		$config = array();
		$page   = ( new MenuPage( 'Test' ) )->config( array( 'unknown' => 'value' ) );

		add_action(
			'themeplate_page_test_load',
			static function ( string $hookname, array $loaded_config ) use ( &$config ): void {
				$config = $loaded_config;
			},
			10,
			2
		);

		wp_set_current_user( 1 );
		$page->menu();
		$page->load();

		$this->assertArrayNotHasKey( 'unknown', $config );
	}

	public function test_config_zero_slug_is_rejected_at_setup(): void {
		$page = ( new MenuPage( 'Test' ) )->config( array( 'menu_slug' => '0' ) );

		$this->expectException( \InvalidArgumentException::class );

		$page->setup();
	}

	public function test_slug_replaces_title_with_no_letters_or_digits(): void {
		$page = ( new MenuPage( '!!!' ) )->slug( 'theme-options' );

		$page->setup();
		wp_set_current_user( 1 );
		do_action( 'admin_menu' );

		$this->assertSame( 'toplevel_page_theme-options', $page->get_hookname() );
	}

	public function test_title_kept_only_as_percent_encoded_characters_registers(): void {
		$page = new MenuPage( "\u{65e5}\u{672c}" );

		$page->setup();
		wp_set_current_user( 1 );
		do_action( 'admin_menu' );

		$this->assertSame( 'toplevel_page_%e6%97%a5%e6%9c%ac', $page->get_hookname() );
	}


	public function test_icon_is_fluent_and_updates_page_config(): void {

		$config = array();
		$page   = new MenuPage( 'Test' );

		add_action(
			'themeplate_page_test_load',
			static function ( string $hookname, array $loaded_config ) use ( &$config ): void {
				$config = $loaded_config;
			},
			10,
			2
		);

		$this->assertSame( $page, $page->icon( 'dashicons-admin-generic' ) );
		$page->load();

		$this->assertSame( 'dashicons-admin-generic', $config['icon_url'] );

	}
}

<?php

/**
 * @package ThemePlate
 */

namespace Tests;

use ThemePlate\Page\CommonInterface;
use ThemePlate\Page\SubMenuPage;

class SubMenuPageTest extends AbstractTester {
	protected function get_tested_instance( array $args ): CommonInterface {
		return ( new SubMenuPage( $args['page_title'] ) )->config( $args['config'] );
	}

	public function test_constructor_rejects_removed_parent_argument(): void {
		$this->expectException( \ArgumentCountError::class );

		new SubMenuPage( 'Test', 'parent' ); // @phpstan-ignore arguments.count
	}

	public function test_constructor_rejects_removed_config_argument(): void {
		$this->expectException( \ArgumentCountError::class );

		new SubMenuPage( 'Test', '', array( 'menu_slug' => 'test' ) ); // @phpstan-ignore arguments.count
	}

	public function test_constructor_ignores_empty_removed_arguments(): void {
		$pages = array(
			'first-page'  => new SubMenuPage( 'First Page', '' ), // @phpstan-ignore arguments.count
			'second-page' => new SubMenuPage( 'Second Page', '', array() ), // @phpstan-ignore arguments.count
		);

		wp_set_current_user( 1 );

		foreach ( $pages as $slug => $page ) {
			$page->parent( 'options-general.php' )->menu();

			$this->assertSame( get_plugin_page_hookname( $slug, 'options-general.php' ), $page->get_hookname() );
		}
	}

	public function test_setup_rejects_empty_slug_under_a_parent(): void {
		$page = ( new SubMenuPage( '!!!' ) )->parent( 'options-general.php' );

		try {
			$page->setup();
			$this->fail( 'setup() did not throw.' );
		} catch ( \InvalidArgumentException $exception ) {
			$this->assertStringContainsString( 'slug()', $exception->getMessage() );
		}

		$this->assertFalse( has_filter( 'allowed_options', array( $page, 'maybe_init_option' ) ) );
		$this->assertFalse( has_action( 'admin_menu', array( $page, 'menu' ) ) );
		$this->assertFalse( has_filter( 'option_page_capability_' ) );
	}

	public function test_menu_does_not_register_load_hook_without_parent(): void {
		$page = ( new SubMenuPage( 'Test' ) )->parent( 'missing-parent' );

		$page->menu();

		$this->assertSame( '', $page->get_hookname() );
		$this->assertFalse( has_action( 'load-', array( $page, 'load' ) ) );
	}


	public function test_parent_is_fluent_and_sanitizes_parent_slug(): void {

		$config = array();
		$page   = new SubMenuPage( 'Test' );

		add_action(
			'themeplate_page_test_load',
			static function ( string $hookname, array $loaded_config ) use ( &$config ): void {
				$config = $loaded_config;
			},
			10,
			2
		);

		$this->assertSame( $page, $page->parent( '<b>options-general.php</b>' ) );
		$page->load();

		$this->assertSame( 'options-general.php', $config['parent_slug'] );

	}
}

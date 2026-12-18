<?php

/**
 * Setup options page
 *
 * @package ThemePlate
 * @since 0.1.0
 */

namespace ThemePlate\Page;

use ThemePlate\Page\Interfaces\SubMenuPageInterface;

class SubMenuPage extends BasePage implements SubMenuPageInterface {

	/**
	 * Takes only the page title. The 2.x parent slug and config arguments were
	 * removed in 3.0.0: a non-empty value in either position throws, an empty
	 * string or empty array is ignored.
	 *
	 * @throws \ArgumentCountError When a removed argument is not empty.
	 */
	public function __construct( string $title ) {

		// Not func_get_args(): it makes PHPStan treat the constructor as variadic and stop flagging extra arguments.
		$args = debug_backtrace( 0, 1 )[0]['args'] ?? array(); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace

		if ( array_key_exists( 1, $args ) && '' !== $args[1] ) {
			throw new \ArgumentCountError( 'SubMenuPage::__construct() takes only the page title since 3.0.0. Pass the parent slug to parent() instead.' );
		}

		if ( array_key_exists( 2, $args ) && array() !== $args[2] ) {
			throw new \ArgumentCountError( 'SubMenuPage::__construct() takes only the page title since 3.0.0. Pass the config array to config() instead.' );
		}

		$this->initialize( $title, array() );

	}


	public function parent( string $slug ): self {

		$this->config['parent_slug'] = sanitize_text_field( $slug );

		return $this;

	}


	/**
	 * @throws \InvalidArgumentException When the menu slug is '' or '0'.
	 */
	public function menu(): void {

		$config = $this->config;

		$this->hookname = (string) add_submenu_page(
			// Parent Slug
			$config['parent_slug'],
			// Page Title
			$this->title,
			// Menu Title
			$config['menu_title'],
			// Capability
			$config['capability'],
			// Menu Slug
			$this->menu_slug(),
			// Content Function
			array( $this, 'create' ),
			// Menu Order
			$config['position']
		);

		if ( '' !== $this->hookname ) {
			add_action( 'load-' . $this->hookname, array( $this, 'load' ) );
		}

	}

}

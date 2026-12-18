<?php

/**
 * Setup options page
 *
 * @package ThemePlate
 * @since 0.1.0
 */

namespace ThemePlate\Page;

use ThemePlate\Page\Interfaces\MenuPageInterface;

class MenuPage extends BasePage implements MenuPageInterface {

	/**
	 * Takes only the page title. The 2.x config argument was removed in 3.0.0:
	 * a non-empty value in its position throws, an empty array is ignored.
	 *
	 * @throws \ArgumentCountError When the removed config argument is not empty.
	 */
	public function __construct( string $title ) {

		// Not func_get_args(): it makes PHPStan treat the constructor as variadic and stop flagging extra arguments.
		$args = debug_backtrace( 0, 1 )[0]['args'] ?? array(); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace

		if ( array_key_exists( 1, $args ) && array() !== $args[1] ) {
			throw new \ArgumentCountError( 'MenuPage::__construct() takes only the page title since 3.0.0. Pass the config array to config() instead.' );
		}

		$this->initialize( $title, array() );

	}


	public function icon( string $url ): self {

		$this->config['icon_url'] = $url;

		return $this;

	}


	/**
	 * @throws \InvalidArgumentException When the menu slug is '' or '0'.
	 */
	public function menu(): void {

		$config = $this->config;

		$this->hookname = add_menu_page(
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
			// Icon URL
			$config['icon_url'],
			// Menu Order
			$config['position']
		);

		add_action( 'load-' . $this->hookname, array( $this, 'load' ) );

	}

}

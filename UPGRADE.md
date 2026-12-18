# Upgrade guide

## From 2.x to 3.0

> Draft: this section is incomplete until v3.0.0 is tagged.

### Requirements

- PHP 8.2 or later.
- WordPress 6.5 or later.
- For maintainers only (require-dev): `themeplate/tester` `^3`.

### Breaking changes

#### `MenuPage` constructor takes only the title

- Affects: code that passes a config array as the second argument of `new MenuPage()`,
  including through a subclass that has no constructor of its own, and subclasses that pass
  one to `parent::__construct()`.
- If not migrated: a non-empty array throws `ArgumentCountError` when the page is
  constructed. An empty positional `array()` is still accepted and ignored. A named
  `config:` argument fails with `Error: Unknown named parameter $config`, even when empty.
  PHPStan reports every extra argument, empty ones included, for example
  `Class ThemePlate\Page\MenuPage constructor invoked with 2 parameters, 1 required`.
- Migrate: pass the array to `config()`, or use the fluent setters (`capability()`,
  `title()`, `slug()`, `position()`, `icon()`). Call `config()` straight after the
  constructor: it resets the menu title and slug to ones derived from the page title unless
  the array sets them, so a `title()` or `slug()` call before it is overwritten.

  ```php
  // 2.x
  new MenuPage( 'Theme Options', array( 'capability' => 'edit_posts', 'icon_url' => 'dashicons-admin-generic' ) );
  // 3.0
  ( new MenuPage( 'Theme Options' ) )->config( array( 'capability' => 'edit_posts', 'icon_url' => 'dashicons-admin-generic' ) );
  ```

#### `SubMenuPage` constructor takes only the title

- Affects: code that passes a parent slug or a config array to `new SubMenuPage()`,
  including through a subclass that has no constructor of its own, and subclasses that pass
  them to `parent::__construct()`.
- If not migrated: a parent slug other than `''`, or a config array other than `array()`,
  throws `ArgumentCountError` when the page is constructed. Empty positional values are
  still accepted and ignored, so `new SubMenuPage( 'Print or Download', '' )` keeps
  running. A named `parent_slug:` or `config:` argument fails with
  `Error: Unknown named parameter`, even when empty. PHPStan reports every extra argument,
  empty ones included, for example
  `Class ThemePlate\Page\SubMenuPage constructor invoked with 2 parameters, 1 required` (or
  3 parameters).
- Migrate: pass the parent slug to `parent()` and the array to `config()`, calling
  `config()` straight after the constructor as for `MenuPage`.

  ```php
  // 2.x
  new SubMenuPage( 'Print or Download', 'site-reports', array( 'capability' => 'moderate_comments' ) );
  // 3.0
  ( new SubMenuPage( 'Print or Download' ) )
  	->config( array( 'capability' => 'moderate_comments' ) )
  	->parent( 'site-reports' );
  ```

  A `parent_slug` key in the 2.x constructor array was always replaced by the second
  argument, while `config()` keeps it, so drop that key when moving the array.
  `parent()` passes the slug through `sanitize_text_field()`, which the 2.x argument did
  not: `' <b>tools.php</b> '` was stored as given and becomes `tools.php`. Slugs such as
  `edit.php?post_type=book` are unchanged.

#### Menu slugs `''` and `'0'` are rejected

- Affects: pages whose menu slug ends up `''` or `'0'`, whether derived from the page title
  or the `menu_title`, or passed to `slug()` or `config()`.
- If not migrated: `InvalidArgumentException` from `setup()`.
- Migrate: Pass a slug such as `theme-options` to `slug()` before calling `setup()`.
  Registration rejects slugs that sanitize to `''` or `'0'`.

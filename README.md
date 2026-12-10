# Quick CPT Manager

A small WordPress plugin that lets you register **custom post types** and **custom taxonomies** from an admin screen. Enter a name, pick a URL slug, choose what the type supports, and you are done. You can change slugs later and export everything as PHP code.

![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777bb4) ![WordPress 6.5+](https://img.shields.io/badge/WordPress-6.5%2B-21759b) ![License GPL-2.0-or-later](https://img.shields.io/badge/license-GPL--2.0--or--later-blue)

## Problem it solves

On client sites I often need a "Projects", "Team" or "Services" post type with one or two taxonomies. Writing `register_post_type()` by hand every time is slow, and large builder plugins add more than the job needs. This plugin keeps it to one screen and a small, readable code base.

Existing tools such as Custom Post Type UI and MB Custom Post Types are more complete. This project focuses on auditable code, safe defaults and a clean PHP export, so it is also useful as a reference for building a secure WordPress admin screen.

## Key features

- Add, edit and delete post types and taxonomies from **Tools > Quick CPT Manager**.
- Change the URL slug at any time. Rewrite rules are flushed once after a change, not on every page load.
- Attach taxonomies to Posts, Pages or your own post types.
- Choose public, archive, hierarchical and "supports" options (title, editor, thumbnail and more).
- Dashicons menu icon per post type.
- **Export as PHP**: copy generated `register_post_type()` / `register_taxonomy()` code into a theme.
- All types use `show_in_rest`, so they work in the block editor and REST API.

## Technology stack

- PHP 8.1+ with `strict_types` and a namespace
- WordPress Options API and `admin-post.php` form handlers
- No external dependencies and no JavaScript build step

## Folder structure

```
quick-cpt-manager/
├── quick-cpt-manager.php        # Plugin header and bootstrap
├── includes/
│   ├── class-store.php          # Saving, loading and validating definitions
│   ├── class-registrar.php      # Calls register_post_type() / register_taxonomy()
│   ├── class-admin-page.php     # Admin screen and form handlers
│   └── class-exporter.php       # PHP code export
├── assets/css/admin.css         # Admin styles (loaded only on this page)
├── tests/smoke-test.php         # Dependency-free logic and security tests
├── uninstall.php                # Removes plugin options on uninstall
├── readme.txt                   # WordPress.org style readme
└── .github/workflows/ci.yml     # PHP lint + smoke tests on PHP 8.1 to 8.5
```

## Installation

1. Download this repository as a ZIP (**Code > Download ZIP**).
2. In WordPress go to **Plugins > Add New > Upload Plugin** and upload the ZIP.
3. Activate **Quick CPT Manager**.

Or clone it into `wp-content/plugins/`:

```bash
cd wp-content/plugins
git clone https://github.com/SyedFaizanHussainAbidi/wp-quick-cpt-manager.git quick-cpt-manager
```

## Usage

1. Open **Tools > Quick CPT Manager**.
2. Under **Add post type**, enter `Project` / `Projects`, key `project`, slug `portfolio`, then click **Add post type**.
3. Under **Add taxonomy**, enter `Project Type` / `Project Types`, key `project_type`, tick **Projects**, then save.
4. Visit `/portfolio/` on the front end to see the archive.
5. To change the URL later, click **Edit**, change the slug and save. The key stays the same, so existing posts are kept.

Example export output (shortened):

```php
add_action( 'init', function () {
	register_post_type( 'project', array( /* labels, rewrite, supports ... */ ) );
	register_taxonomy( 'project_type', array( 'project' ), array( /* ... */ ) );
} );
```

## Security considerations

Checks done in this version:

- Every form handler checks `current_user_can( 'manage_options' )` and a nonce (`check_admin_referer`). Delete links use a nonce tied to the specific item.
- All input is unslashed and sanitized (`sanitize_key`, `sanitize_text_field`, `sanitize_title`). "Supports" and attached post types are checked against allow-lists.
- Keys are validated: length limits (20 for post types, 32 for taxonomies), WordPress reserved terms, and conflicts with types registered by other code.
- All output is escaped (`esc_html`, `esc_attr`, `esc_url`, `esc_textarea`). The smoke test saves `<script>` and `<img onerror>` labels and confirms they are not rendered as HTML.
- No direct database queries. Data is stored with the Options API.
- `uninstall.php` only removes this plugin's own options.

Known limitations:

- Deleting a definition does not delete existing posts or terms. They stay in the database and come back if you re-create the same key.
- Keys cannot be renamed after creation, because that would disconnect content.
- Tests use stubbed WordPress functions. They check the plugin logic, not a full WordPress install. Test on a staging site before production.

## Testing

```bash
find . -name '*.php' -print0 | xargs -0 -n1 php -l
php tests/smoke-test.php
```

The code was also checked with PHP_CodeSniffer using the `WordPress` standard (WPCS 3) and `PHPCompatibilityWP` for PHP 8.1+, with no errors.

## Compatibility

- WordPress 6.5 or later, tested up to 7.1
- PHP 8.1 or later (CI runs PHP 8.1 to 8.5)

## Future improvements

- More label fields and advanced arguments (capability type, REST base).
- JSON import/export between sites.
- Integration tests with the official WordPress test suite.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

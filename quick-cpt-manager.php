<?php
/**
 * Plugin Name:       Quick CPT Manager
 * Plugin URI:        https://github.com/SyedFaizanHussainAbidi/wp-quick-cpt-manager
 * Description:       Register custom post types and taxonomies from a simple admin screen. Change labels and slugs without code, and export the PHP when you want to move them into a theme.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Tested up to:      7.1
 * Requires PHP:      8.1
 * Author:            Syed Faizan Hussain Abidi
 * Author URI:        https://github.com/SyedFaizanHussainAbidi
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       quick-cpt-manager
 * Domain Path:       /languages
 *
 * @package QuickCptManager
 */

declare( strict_types=1 );

namespace QuickCptManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const VERSION     = '1.0.0';
const PLUGIN_FILE = __FILE__;

require_once __DIR__ . '/includes/class-store.php';
require_once __DIR__ . '/includes/class-registrar.php';
require_once __DIR__ . '/includes/class-exporter.php';
require_once __DIR__ . '/includes/class-admin-page.php';

add_action( 'init', array( Registrar::class, 'register_all' ), 5 );
add_action( 'init', array( Registrar::class, 'maybe_flush_rewrites' ), 99 );

if ( is_admin() ) {
	( new Admin_Page() )->hooks();
}

register_activation_hook( __FILE__, array( Store::class, 'request_flush' ) );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

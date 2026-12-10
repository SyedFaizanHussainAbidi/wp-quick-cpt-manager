<?php
/**
 * Remove plugin options on uninstall. Posts and terms are left untouched.
 *
 * @package QuickCptManager
 */

declare( strict_types=1 );

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'qcm_definitions' );
delete_option( 'qcm_flush_rewrites' );

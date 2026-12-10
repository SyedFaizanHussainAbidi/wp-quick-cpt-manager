<?php
/**
 * Generates PHP code for saved definitions.
 *
 * @package QuickCptManager
 */

declare( strict_types=1 );

namespace QuickCptManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lets developers copy the registration code into a theme or custom plugin.
 */
final class Exporter {

	/** Build a PHP snippet that registers every saved item. */
	public static function php(): string {
		$data  = Store::all();
		$lines = array( "add_action( 'init', function () {" );

		foreach ( $data['post_types'] as $key => $def ) {
			$lines[] = sprintf(
				"\tregister_post_type( %s, %s );",
				var_export( (string) $key, true ), // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export -- Used to generate code, not for debugging.
				self::indent( var_export( Registrar::post_type_args( $def ), true ) ) // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export
			);
		}
		foreach ( $data['taxonomies'] as $key => $def ) {
			$types   = isset( $def['object_types'] ) && is_array( $def['object_types'] ) ? $def['object_types'] : array();
			$lines[] = sprintf(
				"\tregister_taxonomy( %s, %s, %s );",
				var_export( (string) $key, true ), // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export
				var_export( $types, true ), // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export
				self::indent( var_export( Registrar::taxonomy_args( $def ), true ) ) // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export
			);
		}

		$lines[] = '} );';
		return implode( "\n", $lines ) . "\n";
	}

	/**
	 * Indent continuation lines by one tab.
	 *
	 * @param string $code Code to indent.
	 */
	private static function indent( string $code ): string {
		return str_replace( "\n", "\n\t", $code );
	}
}

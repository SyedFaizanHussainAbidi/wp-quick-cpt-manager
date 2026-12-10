<?php
/**
 * Registers saved post types and taxonomies with WordPress.
 *
 * @package QuickCptManager
 */

declare( strict_types=1 );

namespace QuickCptManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Turns stored definitions into register_post_type() / register_taxonomy() calls.
 */
final class Registrar {

	/** Register everything on "init". */
	public static function register_all(): void {
		$data = Store::all();

		foreach ( $data['post_types'] as $key => $def ) {
			register_post_type( (string) $key, self::post_type_args( $def ) );
		}
		foreach ( $data['taxonomies'] as $key => $def ) {
			$types = isset( $def['object_types'] ) && is_array( $def['object_types'] ) ? $def['object_types'] : array();
			register_taxonomy( (string) $key, $types, self::taxonomy_args( $def ) );
		}
	}

	/** Flush rewrite rules once after a change, instead of on every request. */
	public static function maybe_flush_rewrites(): void {
		if ( get_option( Store::FLUSH_OPTION ) ) {
			delete_option( Store::FLUSH_OPTION );
			flush_rewrite_rules( false );
		}
	}

	/**
	 * Build register_post_type() arguments.
	 *
	 * @param array<string, mixed> $def Stored definition.
	 * @return array<string, mixed>
	 */
	public static function post_type_args( array $def ): array {
		$singular = (string) ( $def['singular'] ?? '' );
		$plural   = (string) ( $def['plural'] ?? $singular );

		return array(
			'labels'       => array(
				'name'          => $plural,
				'singular_name' => $singular,
				'menu_name'     => $plural,
				/* translators: %s: singular post type label. */
				'add_new_item'  => sprintf( __( 'Add New %s', 'quick-cpt-manager' ), $singular ),
				/* translators: %s: singular post type label. */
				'edit_item'     => sprintf( __( 'Edit %s', 'quick-cpt-manager' ), $singular ),
				/* translators: %s: plural post type label. */
				'all_items'     => sprintf( __( 'All %s', 'quick-cpt-manager' ), $plural ),
				/* translators: %s: plural post type label. */
				'search_items'  => sprintf( __( 'Search %s', 'quick-cpt-manager' ), $plural ),
			),
			'public'       => ! empty( $def['public'] ),
			'show_ui'      => true,
			'show_in_rest' => true,
			'has_archive'  => ! empty( $def['has_archive'] ),
			'hierarchical' => ! empty( $def['hierarchical'] ),
			'menu_icon'    => (string) ( $def['menu_icon'] ?? 'dashicons-admin-post' ),
			'supports'     => isset( $def['supports'] ) && is_array( $def['supports'] ) ? $def['supports'] : array( 'title', 'editor' ),
			'rewrite'      => array(
				'slug'       => (string) ( $def['slug'] ?? '' ),
				'with_front' => false,
			),
		);
	}

	/**
	 * Build register_taxonomy() arguments.
	 *
	 * @param array<string, mixed> $def Stored definition.
	 * @return array<string, mixed>
	 */
	public static function taxonomy_args( array $def ): array {
		$singular = (string) ( $def['singular'] ?? '' );
		$plural   = (string) ( $def['plural'] ?? $singular );

		return array(
			'labels'            => array(
				'name'          => $plural,
				'singular_name' => $singular,
				'menu_name'     => $plural,
				/* translators: %s: singular taxonomy label. */
				'add_new_item'  => sprintf( __( 'Add New %s', 'quick-cpt-manager' ), $singular ),
				/* translators: %s: singular taxonomy label. */
				'edit_item'     => sprintf( __( 'Edit %s', 'quick-cpt-manager' ), $singular ),
			),
			'public'            => ! empty( $def['public'] ),
			'hierarchical'      => ! empty( $def['hierarchical'] ),
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array(
				'slug'       => (string) ( $def['slug'] ?? '' ),
				'with_front' => false,
			),
		);
	}
}

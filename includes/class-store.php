<?php
/**
 * Storage and validation for post type and taxonomy definitions.
 *
 * @package QuickCptManager
 */

declare( strict_types=1 );

namespace QuickCptManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads, validates and saves definitions in a single option.
 */
final class Store {

	public const OPTION       = 'qcm_definitions';
	public const FLUSH_OPTION = 'qcm_flush_rewrites';

	/**
	 * Keys WordPress reserves for its own post types, taxonomies and query vars.
	 *
	 * @see https://developer.wordpress.org/reference/functions/register_taxonomy/#reserved-terms
	 */
	private const RESERVED = array(
		'action',
		'attachment',
		'attachment_id',
		'author',
		'author_name',
		'calendar',
		'cat',
		'category',
		'category__and',
		'category__in',
		'category__not_in',
		'category_name',
		'comments_per_page',
		'comments_popup',
		'custom',
		'customize_messenger_channel',
		'customized',
		'cpage',
		'day',
		'debug',
		'embed',
		'error',
		'exact',
		'feed',
		'fields',
		'hour',
		'link_category',
		'm',
		'minute',
		'monthnum',
		'more',
		'name',
		'nav_menu',
		'nav_menu_item',
		'nonce',
		'nopaging',
		'offset',
		'order',
		'orderby',
		'p',
		'page',
		'page_id',
		'paged',
		'pagename',
		'pb',
		'perm',
		'post',
		'post__in',
		'post__not_in',
		'post_format',
		'post_mime_type',
		'post_status',
		'post_tag',
		'post_type',
		'posts',
		'posts_per_archive_page',
		'posts_per_page',
		'preview',
		'robots',
		's',
		'search',
		'second',
		'sentence',
		'showposts',
		'static',
		'status',
		'subpost',
		'subpost_id',
		'tag',
		'tag__and',
		'tag__in',
		'tag__not_in',
		'tag_id',
		'tag_slug__and',
		'tag_slug__in',
		'taxonomy',
		'tb',
		'term',
		'terms',
		'theme',
		'title',
		'type',
		'types',
		'w',
		'withcomments',
		'withoutcomments',
		'year',
		'revision',
		'custom_css',
		'customize_changeset',
		'oembed_cache',
		'user_request',
		'wp_block',
		'wp_template',
		'wp_template_part',
		'wp_global_styles',
		'wp_navigation',
		'wp_font_family',
		'wp_font_face',
		'wp_theme',
		'wp_template_part_area',
		'wp_pattern_category',
	);

	/** Features a post type may support. */
	public const SUPPORTS = array( 'title', 'editor', 'thumbnail', 'excerpt', 'custom-fields', 'revisions', 'page-attributes', 'author', 'comments' );

	/**
	 * Get all saved definitions.
	 *
	 * @return array{post_types: array<string, array<string, mixed>>, taxonomies: array<string, array<string, mixed>>}
	 */
	public static function all(): array {
		$data = get_option( self::OPTION, array() );
		$data = is_array( $data ) ? $data : array();

		return array(
			'post_types' => isset( $data['post_types'] ) && is_array( $data['post_types'] ) ? $data['post_types'] : array(),
			'taxonomies' => isset( $data['taxonomies'] ) && is_array( $data['taxonomies'] ) ? $data['taxonomies'] : array(),
		);
	}

	/**
	 * Save all definitions and schedule a rewrite flush.
	 *
	 * @param array{post_types: array<string, mixed>, taxonomies: array<string, mixed>} $data Definitions.
	 */
	public static function save( array $data ): void {
		update_option( self::OPTION, $data, true );
		self::request_flush();
	}

	/** Ask for rewrite rules to be flushed once, on the next request. */
	public static function request_flush(): void {
		update_option( self::FLUSH_OPTION, 1, false );
	}

	/**
	 * Validate a post type or taxonomy key.
	 *
	 * @param string $key       Sanitized key.
	 * @param string $kind      "post_type" or "taxonomy".
	 * @param string $editing   Key being edited (allowed to keep its own key).
	 * @return string Empty string when valid, otherwise an error message.
	 */
	public static function validate_key( string $key, string $kind, string $editing = '' ): string {
		$max = 'post_type' === $kind ? 20 : 32;

		if ( '' === $key ) {
			return __( 'The key is required and may only use lowercase letters, numbers, dashes and underscores.', 'quick-cpt-manager' );
		}
		if ( strlen( $key ) > $max ) {
			/* translators: %d: maximum number of characters. */
			return sprintf( __( 'The key must be %d characters or fewer.', 'quick-cpt-manager' ), $max );
		}
		if ( in_array( $key, self::RESERVED, true ) ) {
			return __( 'That key is reserved by WordPress. Please choose another one.', 'quick-cpt-manager' );
		}

		$data  = self::all();
		$group = 'post_type' === $kind ? 'post_types' : 'taxonomies';
		$ours  = isset( $data[ $group ][ $key ] );

		if ( $key !== $editing && $ours ) {
			return __( 'You already have an item with that key.', 'quick-cpt-manager' );
		}

		$exists = 'post_type' === $kind ? post_type_exists( $key ) : taxonomy_exists( $key );
		if ( $exists && ! $ours ) {
			return __( 'Another plugin or theme already registers that key.', 'quick-cpt-manager' );
		}

		return '';
	}

	/**
	 * Clean a rewrite slug. Allows lowercase letters, numbers, dashes and one level of "/".
	 *
	 * @param string $slug     Raw slug.
	 * @param string $fallback Used when the slug is empty.
	 */
	public static function clean_slug( string $slug, string $fallback ): string {
		$parts = array_filter( array_map( 'sanitize_title', explode( '/', $slug ) ) );
		$clean = implode( '/', array_slice( $parts, 0, 2 ) );
		return '' !== $clean ? $clean : sanitize_title( $fallback );
	}

	/**
	 * Validate a Dashicons class name.
	 *
	 * @param string $icon Raw icon name.
	 */
	public static function clean_icon( string $icon ): string {
		$icon = sanitize_html_class( $icon );
		return 1 === preg_match( '/^dashicons-[a-z0-9-]+$/', $icon ) ? $icon : 'dashicons-admin-post';
	}
}

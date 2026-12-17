<?php
/**
 * Sites
 *
 * @author    Pronamic
 * @copyright 2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\InfiniteWP
 */

declare(strict_types=1);

namespace Pronamic\Orbis\InfiniteWP;

/**
 * Sites class
 *
 * The link between posts and the sites in InfiniteWP. A post type opts in
 * with the `orbis-infinitewp-site` feature, optionally with the meta key of
 * the URL of the site, which the `link` command matches on:
 *
 * ```php
 * 'supports' => [
 *     'orbis-infinitewp-site' => [
 *         'url_meta_key' => '_orbis_wp_install_url',
 *     ],
 * ],
 * ```
 */
final class Sites {
	/**
	 * Get the post types that support InfiniteWP sites.
	 *
	 * @return string[]
	 */
	public static function post_types(): array {
		return \array_values( \get_post_types_by_support( 'orbis-infinitewp-site' ) );
	}

	/**
	 * Check if the post type of a post supports InfiniteWP sites.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function is_supported( int $post_id ): bool {
		$post_type = \get_post_type( $post_id );

		return false !== $post_type && \post_type_supports( $post_type, 'orbis-infinitewp-site' );
	}

	/**
	 * Get the InfiniteWP site ID of a post.
	 *
	 * @param int $post_id Post ID.
	 * @return int 0 when the post is not linked to a site.
	 */
	public static function get_site_id( int $post_id ): int {
		$value = \get_post_meta( $post_id, '_orbis_infinitewp_site_id', true );

		return \is_numeric( $value ) ? \absint( $value ) : 0;
	}

	/**
	 * Set the InfiniteWP site ID of a post, 0 removes the link.
	 *
	 * @param int $post_id Post ID.
	 * @param int $site_id InfiniteWP site ID.
	 * @return void
	 */
	public static function set_site_id( int $post_id, int $site_id ): void {
		if ( $post_id <= 0 ) {
			return;
		}

		if ( $site_id <= 0 ) {
			\delete_post_meta( $post_id, '_orbis_infinitewp_site_id' );

			return;
		}

		\update_post_meta( $post_id, '_orbis_infinitewp_site_id', $site_id );
	}

	/**
	 * Get the URL of the site of a post, from the `url_meta_key` of the post type support.
	 *
	 * @param int $post_id Post ID.
	 * @return string Empty when the post type has no URL meta key or the post has no URL.
	 */
	public static function get_url( int $post_id ): string {
		$post_type = \get_post_type( $post_id );

		if ( false === $post_type ) {
			return '';
		}

		$supports = \get_all_post_type_supports( $post_type )['orbis-infinitewp-site'] ?? null;
		$args     = \is_array( $supports ) && \is_array( $supports[0] ?? null ) ? $supports[0] : [];
		$meta_key = $args['url_meta_key'] ?? '';

		if ( ! \is_string( $meta_key ) || '' === $meta_key ) {
			return '';
		}

		$url = \get_post_meta( $post_id, $meta_key, true );

		return \is_string( $url ) ? $url : '';
	}

	/**
	 * Get the URL that opens a site in the InfiniteWP admin panel.
	 *
	 * The panel URL can be changed with the `orbis_infinitewp_panel_url` filter.
	 *
	 * @param int $site_id InfiniteWP site ID.
	 * @return string
	 */
	public static function get_panel_url( int $site_id ): string {
		if ( $site_id <= 0 ) {
			return '';
		}

		$panel_url = \apply_filters( 'orbis_infinitewp_panel_url', 'https://infinitewp.pronamic.eu/' );

		if ( ! \is_string( $panel_url ) || '' === $panel_url ) {
			return '';
		}

		return \add_query_arg(
			[
				'action' => 'loadSite',
				'siteID' => $site_id,
			],
			\trailingslashit( $panel_url ) . 'ajax.php'
		);
	}
}

<?php
/**
 * CLI controller
 *
 * @author    Pronamic
 * @copyright 2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\InfiniteWP
 */

declare(strict_types=1);

namespace Pronamic\Orbis\InfiniteWP;

use RuntimeException;
use WP_CLI;
use WP_Post;
use WP_Query;

/**
 * CLI controller class
 */
final class CliController {
	/**
	 * Setup.
	 *
	 * @return void
	 */
	public function setup(): void {
		if ( ! ( \defined( 'WP_CLI' ) && \WP_CLI ) ) {
			return;
		}

		WP_CLI::add_command(
			'orbis-infinitewp link',
			$this->link( ... ),
			[
				'shortdesc' => 'Link posts to their site in InfiniteWP, by URL.',
				'longdesc'  => 'Sets the InfiniteWP site ID of a post without one when exactly one site in the InfiniteWP database has the same URL, compared without scheme, `www.` and trailing slash. The URL is read from the `url_meta_key` of the `orbis-infinitewp-site` post type support. Posts that are already linked are left as they are.',
				'synopsis'  => [
					[
						'type'        => 'assoc',
						'name'        => 'post-type',
						'description' => 'Only posts of this post type, one of the post types that support `orbis-infinitewp-site`.',
						'optional'    => true,
					],
					[
						'type'        => 'flag',
						'name'        => 'dry-run',
						'description' => 'Only report what would happen.',
						'optional'    => true,
					],
				],
			]
		);

		WP_CLI::add_command(
			'orbis-infinitewp migrate-meta',
			$this->migrate_meta( ... ),
			[
				'shortdesc' => 'Move InfiniteWP site IDs from another meta key to `_orbis_infinitewp_site_id`.',
				'longdesc'  => 'For example `wp orbis-infinitewp migrate-meta _orbis_wp_install_infinitewp_id`. Only posts of post types that support `orbis-infinitewp-site` are migrated. The old meta is deleted after it is moved, also when the post already has the same site ID. Posts with another site ID are skipped.',
				'synopsis'  => [
					[
						'type'        => 'positional',
						'name'        => 'meta-key',
						'description' => 'The meta key to move the site IDs from.',
					],
					[
						'type'        => 'flag',
						'name'        => 'dry-run',
						'description' => 'Only report what would happen.',
						'optional'    => true,
					],
				],
			]
		);
	}

	/**
	 * Get the post types to process, from the `post-type` argument.
	 *
	 * @param array<string, string|bool> $assoc_args Associative arguments.
	 * @return string[]
	 */
	private function get_post_types( array $assoc_args ): array {
		$post_types = Sites::post_types();

		if ( [] === $post_types ) {
			WP_CLI::error( 'There are no post types that support `orbis-infinitewp-site`.' );
		}

		$post_type = $assoc_args['post-type'] ?? '';

		if ( ! \is_string( $post_type ) || '' === $post_type ) {
			return $post_types;
		}

		if ( ! \in_array( $post_type, $post_types, true ) ) {
			WP_CLI::error( \sprintf( 'The post type %s does not support `orbis-infinitewp-site`, use one of: %s.', $post_type, \implode( ', ', $post_types ) ) );
		}

		return [ $post_type ];
	}

	/**
	 * Get posts.
	 *
	 * @param string[]             $post_types Post types.
	 * @param array<string, mixed> $args       Extra query arguments.
	 * @return WP_Post[]
	 */
	private function get_posts( array $post_types, array $args = [] ): array {
		$query = new WP_Query(
			[
				'post_type'              => $post_types,
				'post_status'            => 'any',
				// phpcs:ignore WordPressVIPMinimum.Performance.NoPaging.posts_per_page_posts_per_page -- A few hundred posts, processed by a command.
				'posts_per_page'         => -1,
				'orderby'                => 'title',
				'order'                  => 'ASC',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
			] + $args
		);

		return \array_values( \array_filter( $query->posts ?? [], fn( $post ) => $post instanceof WP_Post ) );
	}

	/**
	 * Summarize the counts per action.
	 *
	 * @param array<string, int> $counts Counts keyed by action.
	 * @return string
	 */
	private static function summary( array $counts ): string {
		if ( [] === $counts ) {
			return 'none';
		}

		return \implode(
			', ',
			\array_map(
				fn( $action, $count ) => $count . ' ' . $action,
				\array_keys( $counts ),
				$counts
			)
		);
	}

	/**
	 * Link posts to their site in InfiniteWP, by URL.
	 *
	 * @param string[]                   $args       Positional arguments.
	 * @param array<string, string|bool> $assoc_args Associative arguments.
	 * @return void
	 */
	private function link( array $args, array $assoc_args ): void {
		$dry_run    = true === ( $assoc_args['dry-run'] ?? false );
		$post_types = $this->get_post_types( $assoc_args );

		try {
			$site_urls = ( new Database() )->get_site_urls();
		} catch ( RuntimeException $e ) {
			WP_CLI::error( \sprintf( 'Could not read the InfiniteWP sites: %s', $e->getMessage() ) );
		}

		$sites_by_url = [];

		foreach ( $site_urls as $site_id => $url ) {
			$sites_by_url[ Database::normalize_url( $url ) ][] = $site_id;
		}

		$posts = $this->get_posts( $post_types );

		$linked_sites = [];

		foreach ( $posts as $post ) {
			$site_id = Sites::get_site_id( $post->ID );

			if ( 0 !== $site_id ) {
				$linked_sites[ $site_id ] = $post->ID;
			}
		}

		$total  = \count( $posts );
		$counts = [];

		WP_CLI::log( \sprintf( '%s %d posts (%s) against %d InfiniteWP sites.', $dry_run ? 'Checking' : 'Linking', $total, \implode( ', ', $post_types ), \count( $site_urls ) ) );

		foreach ( $posts as $index => $post ) {
			$url     = Database::normalize_url( Sites::get_url( $post->ID ) );
			$matches = '' === $url ? [] : ( $sites_by_url[ $url ] ?? [] );
			$current = Sites::get_site_id( $post->ID );

			if ( 0 !== $current ) {
				$action = 'skipped';

				if ( ! \array_key_exists( $current, $site_urls ) ) {
					$reason = \sprintf( 'linked to site %d, which is not in InfiniteWP', $current );
				} elseif ( \in_array( $current, $matches, true ) ) {
					$reason = \sprintf( 'already linked to site %d', $current );
				} else {
					$reason = \sprintf( 'linked to site %d (%s), the URL matches %s', $current, $site_urls[ $current ], [] === $matches ? 'no site' : 'site ' . \implode( ', ', $matches ) );
				}
			} elseif ( '' === $url ) {
				$action = 'skipped';
				$reason = 'no URL';
			} elseif ( [] === $matches ) {
				$action = 'skipped';
				$reason = 'no InfiniteWP site with this URL';
			} elseif ( \count( $matches ) > 1 ) {
				$action = 'skipped';
				$reason = \sprintf( 'several InfiniteWP sites with this URL: %s', \implode( ', ', $matches ) );
			} elseif ( \array_key_exists( $matches[0], $linked_sites ) ) {
				$action = 'skipped';
				$reason = \sprintf( 'site %d is already linked to post %d', $matches[0], $linked_sites[ $matches[0] ] );
			} else {
				$action = 'linked';
				$reason = \sprintf( 'site %d (%s)', $matches[0], $site_urls[ $matches[0] ] );

				$linked_sites[ $matches[0] ] = $post->ID;

				if ( ! $dry_run ) {
					Sites::set_site_id( $post->ID, $matches[0] );
				}
			}

			$counts[ $action ] = ( $counts[ $action ] ?? 0 ) + 1;

			WP_CLI::log( \sprintf( '[%d/%d] Post %d (%s): %s, %s', $index + 1, $total, $post->ID, $post->post_title, $action, $reason ) );
		}

		WP_CLI::success( \sprintf( '%s %d posts: %s.', $dry_run ? 'Checked' : 'Processed', $total, self::summary( $counts ) ) );
	}

	/**
	 * Move InfiniteWP site IDs from another meta key.
	 *
	 * @param string[]                   $args       Positional arguments, the meta key.
	 * @param array<string, string|bool> $assoc_args Associative arguments.
	 * @return void
	 */
	private function migrate_meta( array $args, array $assoc_args ): void {
		$dry_run  = true === ( $assoc_args['dry-run'] ?? false );
		$meta_key = $args[0] ?? '';

		if ( '' === $meta_key || '_orbis_infinitewp_site_id' === $meta_key ) {
			WP_CLI::error( 'Give the meta key to move the site IDs from.' );
		}

		$posts = $this->get_posts(
			$this->get_post_types( $assoc_args ),
			[
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One-time migration.
				'meta_key' => $meta_key,
			]
		);

		$total  = \count( $posts );
		$counts = [];

		WP_CLI::log( \sprintf( '%s %d posts with %s.', $dry_run ? 'Checking' : 'Migrating', $total, $meta_key ) );

		foreach ( $posts as $index => $post ) {
			$value   = \get_post_meta( $post->ID, $meta_key, true );
			$old     = \is_numeric( $value ) ? \absint( $value ) : 0;
			$current = Sites::get_site_id( $post->ID );

			if ( 0 === $old ) {
				$action = 'cleaned';
				$reason = 'no site ID in the old meta';
			} elseif ( 0 !== $current && $current !== $old ) {
				$action = 'skipped';
				$reason = \sprintf( 'already linked to site %d, the old meta has site %d', $current, $old );
			} elseif ( $current === $old ) {
				$action = 'cleaned';
				$reason = \sprintf( 'already linked to site %d', $current );
			} else {
				$action = 'migrated';
				$reason = \sprintf( 'site %d', $old );

				if ( ! $dry_run ) {
					Sites::set_site_id( $post->ID, $old );
				}
			}

			if ( 'skipped' !== $action && ! $dry_run && $post->ID > 0 ) {
				\delete_post_meta( $post->ID, $meta_key );
			}

			$counts[ $action ] = ( $counts[ $action ] ?? 0 ) + 1;

			WP_CLI::log( \sprintf( '[%d/%d] Post %d (%s): %s, %s', $index + 1, $total, $post->ID, $post->post_title, $action, $reason ) );
		}

		WP_CLI::success( \sprintf( '%s %d posts: %s.', $dry_run ? 'Checked' : 'Processed', $total, self::summary( $counts ) ) );
	}
}

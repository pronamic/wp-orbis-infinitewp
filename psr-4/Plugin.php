<?php
/**
 * Plugin
 *
 * @author    Pronamic
 * @copyright 2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\InfiniteWP
 */

declare(strict_types=1);

namespace Pronamic\Orbis\InfiniteWP;

/**
 * Plugin class
 */
final class Plugin {
	/**
	 * Instance.
	 *
	 * @var self|null
	 */
	private static $instance = null;

	/**
	 * Return instance of this class.
	 *
	 * @return self A single instance of this class.
	 */
	public static function instance(): self {
		self::$instance ??= new self();

		return self::$instance;
	}

	/**
	 * Construct.
	 */
	private function __construct() {
		\add_action( 'init', $this->register_post_meta( ... ), 20 );

		\add_filter( 'orbis_wordpress_installations_websites_json_item', $this->websites_json_item( ... ), 10, 2 );

		( new Login() )->setup();
		( new Frontend() )->setup();
		( new CliController() )->setup();

		if ( \is_admin() ) {
			( new Admin() )->setup();
		}
	}

	/**
	 * Register the site ID meta for the post types that support `orbis-infinitewp-site`.
	 *
	 * Runs after the post types are registered.
	 *
	 * @return void
	 */
	private function register_post_meta(): void {
		foreach ( Sites::post_types() as $post_type ) {
			\register_post_meta(
				$post_type,
				'_orbis_infinitewp_site_id',
				[
					'type'              => 'integer',
					'description'       => \__( 'ID of the site in InfiniteWP.', 'orbis_infinitewp' ),
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => 'absint',
					'auth_callback'     => fn( $allowed, $meta_key, $post_id ) => \current_user_can( 'edit_post', $post_id ),
				]
			);
		}
	}

	/**
	 * Add the InfiniteWP site ID to an item of the `websites.json` export of Orbis WordPress Installations.
	 *
	 * @param mixed $item    Item.
	 * @param mixed $post_id Post ID of the installation.
	 * @return mixed
	 */
	private function websites_json_item( $item, $post_id ) {
		if ( ! \is_array( $item ) || ! \is_int( $post_id ) ) {
			return $item;
		}

		$site_id = Sites::get_site_id( $post_id );

		if ( 0 !== $site_id ) {
			$item['infinitewp_id'] = $site_id;
		}

		return $item;
	}
}

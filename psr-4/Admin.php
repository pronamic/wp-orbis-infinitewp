<?php
/**
 * Admin
 *
 * @author    Pronamic
 * @copyright 2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\InfiniteWP
 */

declare(strict_types=1);

namespace Pronamic\Orbis\InfiniteWP;

use WP_Post;

/**
 * Admin class
 *
 * Adds an InfiniteWP meta box to the post types that support
 * `orbis-infinitewp-site`.
 */
final class Admin {
	/**
	 * Setup.
	 *
	 * @return void
	 */
	public function setup(): void {
		\add_action( 'add_meta_boxes', $this->add_meta_boxes( ... ) );
		\add_action( 'save_post', $this->save_post( ... ) );
	}

	/**
	 * Add meta boxes.
	 *
	 * @param string $post_type Post type.
	 * @return void
	 */
	private function add_meta_boxes( $post_type ): void {
		if ( ! \post_type_supports( $post_type, 'orbis-infinitewp-site' ) ) {
			return;
		}

		\add_meta_box(
			'orbis_infinitewp_site',
			\__( 'InfiniteWP', 'orbis_infinitewp' ),
			$this->meta_box_site( ... ),
			$post_type,
			'side'
		);
	}

	/**
	 * Meta box InfiniteWP site.
	 *
	 * @param WP_Post $post Post.
	 * @return void
	 */
	private function meta_box_site( WP_Post $post ): void {
		$site_id = Sites::get_site_id( $post->ID );

		\wp_nonce_field( 'orbis_infinitewp_save_site', 'orbis_infinitewp_site_nonce' );

		?>
		<p>
			<label for="orbis_infinitewp_site_id"><?php \esc_html_e( 'Site ID', 'orbis_infinitewp' ); ?></label><br />
			<input id="orbis_infinitewp_site_id" name="_orbis_infinitewp_site_id" value="<?php echo \esc_attr( 0 === $site_id ? '' : (string) $site_id ); ?>" type="number" min="1" class="small-text code" autocomplete="off" data-lpignore="true" />
		</p>

		<p class="description">
			<?php \esc_html_e( 'ID of the site in InfiniteWP, used to log in to the WordPress admin through the InfiniteWP Client.', 'orbis_infinitewp' ); ?>
		</p>

		<?php if ( 0 !== $site_id ) : ?>

			<p>
				<a href="<?php echo \esc_url( Sites::get_panel_url( $site_id ) ); ?>" target="_blank" rel="noopener noreferrer"><?php \esc_html_e( 'Open in InfiniteWP', 'orbis_infinitewp' ); ?></a>
			</p>

		<?php endif; ?>
		<?php
	}

	/**
	 * Save post.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	private function save_post( $post_id ): void {
		$post_id = (int) $post_id;

		if ( \defined( 'DOING_AUTOSAVE' ) && \DOING_AUTOSAVE ) {
			return;
		}

		$nonce = isset( $_POST['orbis_infinitewp_site_nonce'] ) && \is_string( $_POST['orbis_infinitewp_site_nonce'] ) ? \sanitize_text_field( \wp_unslash( $_POST['orbis_infinitewp_site_nonce'] ) ) : '';

		if ( '' === $nonce || ! \wp_verify_nonce( $nonce, 'orbis_infinitewp_save_site' ) ) {
			return;
		}

		if ( ! Sites::is_supported( $post_id ) || ! \current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$site_id = isset( $_POST['_orbis_infinitewp_site_id'] ) && \is_string( $_POST['_orbis_infinitewp_site_id'] ) ? \absint( $_POST['_orbis_infinitewp_site_id'] ) : 0;

		Sites::set_site_id( $post_id, $site_id );
	}
}

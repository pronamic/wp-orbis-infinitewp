<?php
/**
 * Frontend
 *
 * @author    Pronamic
 * @copyright 2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\InfiniteWP
 */

declare(strict_types=1);

namespace Pronamic\Orbis\InfiniteWP;

/**
 * Frontend class
 *
 * Adds an InfiniteWP card to the side column of the Orbis theme for posts
 * linked to an InfiniteWP site, and an InfiniteWP badge and a log in button
 * to the rows of the Orbis WordPress Installations overview.
 */
final class Frontend {
	/**
	 * Setup.
	 *
	 * @return void
	 */
	public function setup(): void {
		\add_action( 'orbis_before_side_content', $this->side_card( ... ), 20 );
		\add_action( 'orbis_wordpress_installations_row_links', $this->row_links( ... ) );
		\add_action( 'orbis_wordpress_installations_row_actions', $this->row_actions( ... ) );
	}

	/**
	 * Side card.
	 *
	 * @return void
	 */
	private function side_card(): void {
		if ( ! \is_singular() ) {
			return;
		}

		$post_id = (int) \get_the_ID();

		if ( ! Sites::is_supported( $post_id ) ) {
			return;
		}

		$site_id = Sites::get_site_id( $post_id );

		if ( 0 === $site_id ) {
			return;
		}

		$login_url = Login::get_url( $post_id );
		$panel_url = Sites::get_panel_url( $site_id );

		?>
		<div class="card mb-3">
			<div class="card-header"><?php \esc_html_e( 'InfiniteWP', 'orbis_infinitewp' ); ?></div>
			<div class="card-body">
				<dl>
					<dt><?php \esc_html_e( 'Site ID', 'orbis_infinitewp' ); ?></dt>
					<dd><?php echo \esc_html( (string) $site_id ); ?></dd>
				</dl>

				<div class="d-flex flex-wrap gap-2">
					<?php if ( '' !== $login_url ) : ?>

						<a class="btn btn-primary btn-sm" href="<?php echo \esc_url( $login_url ); ?>" target="_blank" rel="noopener noreferrer">
							<i class="fas fa-sign-in-alt" aria-hidden="true"></i> <?php \esc_html_e( 'Log in to WordPress admin', 'orbis_infinitewp' ); ?>
						</a>

					<?php endif; ?>

					<?php if ( '' !== $panel_url ) : ?>

						<a class="btn btn-outline-secondary btn-sm" href="<?php echo \esc_url( $panel_url ); ?>" target="_blank" rel="noopener noreferrer">
							<i class="fas fa-external-link-alt" aria-hidden="true"></i> <?php \esc_html_e( 'Open in InfiniteWP', 'orbis_infinitewp' ); ?>
						</a>

					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Row links in the overview of Orbis WordPress Installations.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	private function row_links( $post_id ): void {
		$post_id = (int) $post_id;

		if ( ! Sites::is_supported( $post_id ) ) {
			return;
		}

		$site_id = Sites::get_site_id( $post_id );

		if ( 0 === $site_id ) {
			return;
		}

		$title = \sprintf(
			/* translators: %d: InfiniteWP site ID */
			\__( 'InfiniteWP site %d', 'orbis_infinitewp' ),
			$site_id
		);

		$panel_url = Sites::get_panel_url( $site_id );

		if ( '' === $panel_url ) {
			\printf(
				'<span class="badge text-bg-light border" title="%s">InfiniteWP</span>',
				\esc_attr( $title )
			);

			return;
		}

		\printf(
			'<a class="badge text-bg-light border text-decoration-none" href="%s" target="_blank" rel="noopener noreferrer" title="%s">InfiniteWP</a>',
			\esc_url( $panel_url ),
			\esc_attr( $title )
		);
	}

	/**
	 * Row actions in the overview of Orbis WordPress Installations.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	private function row_actions( $post_id ): void {
		$post_id = (int) $post_id;

		if ( ! Sites::is_supported( $post_id ) ) {
			return;
		}

		$login_url = Login::get_url( $post_id );

		if ( '' === $login_url ) {
			return;
		}

		?>
		<a class="btn btn-primary btn-sm" href="<?php echo \esc_url( $login_url ); ?>" target="_blank" rel="noopener noreferrer" title="<?php \esc_attr_e( 'Log in to the WordPress admin through InfiniteWP, without a password', 'orbis_infinitewp' ); ?>">
			<i class="fas fa-sign-in-alt" aria-hidden="true"></i> <?php \esc_html_e( 'Log in', 'orbis_infinitewp' ); ?>
		</a>
		<?php
	}
}

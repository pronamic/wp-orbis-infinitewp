<?php
/**
 * Login
 *
 * @author    Pronamic
 * @copyright 2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\InfiniteWP
 */

declare(strict_types=1);

namespace Pronamic\Orbis\InfiniteWP;

use RuntimeException;

/**
 * Login class
 *
 * Opens the WordPress admin of a site, logged in, the way the "Open admin
 * in a new tab" of the InfiniteWP admin panel does: a URL with `auto_login`,
 * signed with the private key the panel stores for the site, which the
 * InfiniteWP Client plugin on the site verifies with its public key before
 * it logs the user in.
 *
 * The site data is read from the database of our InfiniteWP admin panel,
 * see `Database`.
 *
 * @link https://wordpress.org/plugins/iwp-client/
 * @phpstan-import-type Site from Database
 */
final class Login {
	/**
	 * Setup.
	 *
	 * @return void
	 */
	public function setup(): void {
		\add_action( 'admin_post_orbis_infinitewp_login', $this->handle_login( ... ) );
	}

	/**
	 * Get the URL that logs the current user in to the WordPress admin of
	 * the InfiniteWP site of a post.
	 *
	 * @param int $post_id Post ID.
	 * @return string Empty when the post is not linked to a site in InfiniteWP or the user may not edit it.
	 */
	public static function get_url( int $post_id ): string {
		if ( 0 === Sites::get_site_id( $post_id ) || ! \current_user_can( 'edit_post', $post_id ) ) {
			return '';
		}

		return \wp_nonce_url(
			\add_query_arg(
				[
					'action' => 'orbis_infinitewp_login',
					'post'   => $post_id,
				],
				\admin_url( 'admin-post.php' )
			),
			'orbis_infinitewp_login_' . $post_id
		);
	}

	/**
	 * Handle the login request.
	 *
	 * Signs the login URL at the moment of the click and redirects to it, so
	 * a signed URL never ends up in a page.
	 *
	 * @return void
	 */
	private function handle_login(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Verified with `check_admin_referer()` below.
		$post_id = isset( $_GET['post'] ) && \is_string( $_GET['post'] ) ? \absint( $_GET['post'] ) : 0;

		\check_admin_referer( 'orbis_infinitewp_login_' . $post_id );

		if ( ! \current_user_can( 'edit_post', $post_id ) ) {
			\wp_die( \esc_html__( 'You are not allowed to log in to this site.', 'orbis_infinitewp' ), '', [ 'response' => 403 ] );
		}

		$site_id = Sites::is_supported( $post_id ) ? Sites::get_site_id( $post_id ) : 0;

		if ( 0 === $site_id ) {
			\wp_die( \esc_html__( 'This post is not linked to a site in InfiniteWP.', 'orbis_infinitewp' ), '', [ 'response' => 404 ] );
		}

		try {
			$site = ( new Database() )->get_site( $site_id );
		} catch ( RuntimeException $e ) {
			\wp_die(
				\esc_html(
					\sprintf(
						/* translators: %s: error message */
						\__( 'Could not read the site from the InfiniteWP database: %s', 'orbis_infinitewp' ),
						$e->getMessage()
					)
				),
				'',
				[ 'response' => 500 ]
			);
		}

		if ( null === $site ) {
			\wp_die( \esc_html__( 'The site was not found in InfiniteWP.', 'orbis_infinitewp' ), '', [ 'response' => 404 ] );
		}

		$url = self::build_url( $site, (int) \floor( \microtime( true ) * 1000 ) );

		if ( '' === $url ) {
			\wp_die( \esc_html__( 'Could not sign the login URL with the InfiniteWP key of this site.', 'orbis_infinitewp' ), '', [ 'response' => 500 ] );
		}

		/**
		 * Fires before the user is sent to the WordPress admin of an InfiniteWP site, for example to log it.
		 *
		 * @param int    $post_id  Post ID.
		 * @param int    $site_id  InfiniteWP site ID.
		 * @param string $username WordPress username the user is logged in with.
		 */
		\do_action( 'orbis_infinitewp_login', $post_id, $site_id, $site['adminUsername'] );

		\nocache_headers();

		\header( 'Referrer-Policy: no-referrer' );

		// phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- The admin URL of the site is on another host.
		\wp_redirect( $url );

		exit;
	}

	/**
	 * Build the signed login URL, like `loadSiteProcessor()` of the InfiniteWP admin panel.
	 *
	 * The InfiniteWP Client verifies the signature of `iwp_goto . message_id`
	 * and only accepts a message ID higher than the last one it saw, so a URL
	 * cannot be used twice. The panel uses its history IDs, we use the time
	 * in milliseconds, which is always higher.
	 *
	 * @param array $site       Site from the InfiniteWP database.
	 * @param int   $message_id Message ID.
	 * @return string Empty when the URL cannot be signed.
	 * @phpstan-param Site $site
	 */
	public static function build_url( array $site, int $message_id ): string {
		if ( '' === $site['adminURL'] || '' === $site['adminUsername'] ) {
			return '';
		}

		$where = '';
		$data  = $where . $message_id;

		$query = [
			'auto_login' => '1',
			'iwp_goto'   => $where,
			'message_id' => (string) $message_id,
			'username'   => $site['adminUsername'],
		];

		if ( '1' === $site['isOpenSSLActive'] ) {
			$private_key_pem = \base64_decode( $site['privateKey'], true );
			$private_key     = false === $private_key_pem ? false : \openssl_pkey_get_private( $private_key_pem );

			if ( false === $private_key || ! \openssl_sign( $data, $signature_new, $private_key, \OPENSSL_ALGO_SHA256 ) || ! \is_string( $signature_new ) ) {
				return '';
			}

			// Older InfiniteWP Clients only know the SHA-1 `signature`, newer ones prefer `signature_new`.
			$query['signature']     = \openssl_sign( $data, $signature, $private_key, \OPENSSL_ALGO_SHA1 ) && \is_string( $signature ) ? \base64_encode( $signature ) : '';
			$query['signature_new'] = \base64_encode( $signature_new );
		} else {
			$query['signature'] = \base64_encode( \md5( $data . $site['randomSignature'] ) );
		}

		$url = \add_query_arg( \array_map( rawurlencode( ... ), $query ), $site['adminURL'] );

		$http_auth = '' === $site['httpAuth'] ? false : \unserialize( $site['httpAuth'], [ 'allowed_classes' => false ] ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize -- Serialized by the InfiniteWP admin panel, without classes.

		if ( \is_array( $http_auth ) && \is_string( $http_auth['username'] ?? null ) && '' !== $http_auth['username'] ) {
			$password = \is_string( $http_auth['password'] ?? null ) ? $http_auth['password'] : '';

			$url = \preg_replace( '#://#', '://' . \rawurlencode( $http_auth['username'] ) . ':' . \rawurlencode( $password ) . '@', $url, 1 ) ?? $url;
		}

		return $url;
	}
}

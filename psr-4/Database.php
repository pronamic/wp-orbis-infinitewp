<?php
/**
 * Database
 *
 * @author    Pronamic
 * @copyright 2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\InfiniteWP
 */

declare(strict_types=1);

namespace Pronamic\Orbis\InfiniteWP;

use PDO;
use RuntimeException;

/**
 * Database class
 *
 * Reads the sites from the database of our InfiniteWP admin panel, with the
 * `orbis_infinitewp_db_*` options.
 *
 * @phpstan-type Site array{adminURL: string, adminUsername: string, privateKey: string, isOpenSSLActive: string, randomSignature: string, httpAuth: string}
 */
final class Database {
	/**
	 * Connection, created on first use.
	 *
	 * @var PDO|null
	 */
	private ?PDO $pdo = null;

	/**
	 * Get the connection.
	 *
	 * @return PDO
	 * @throws RuntimeException When the database is not configured, or a `PDOException` when the connection fails.
	 */
	private function pdo(): PDO {
		if ( null !== $this->pdo ) {
			return $this->pdo;
		}

		$host = self::string( \get_option( 'orbis_infinitewp_db_host' ) );
		$name = self::string( \get_option( 'orbis_infinitewp_db_name' ) );

		if ( '' === $host || '' === $name ) {
			throw new RuntimeException( 'The InfiniteWP database is not configured, see the `orbis_infinitewp_db_*` options.' );
		}

		$this->pdo = new PDO(
			\sprintf( 'mysql:host=%s;dbname=%s;charset=utf8mb4', $host, $name ),
			self::string( \get_option( 'orbis_infinitewp_db_user' ) ),
			self::string( \get_option( 'orbis_infinitewp_db_password' ) ),
			[
				PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
			]
		);

		return $this->pdo;
	}

	/**
	 * Get a site with the data to sign a login URL.
	 *
	 * @param int $site_id InfiniteWP site ID.
	 * @return array|null
	 * @phpstan-return Site|null
	 * @throws RuntimeException When the database cannot be read.
	 */
	public function get_site( int $site_id ): ?array {
		$statement = $this->pdo()->prepare(
			<<<'SQL'
			SELECT
				adminURL,
				adminUsername,
				privateKey,
				isOpenSSLActive,
				randomSignature,
				httpAuth
			FROM
				iwp_sites
			WHERE
				siteID = :site_id
			SQL
		);

		$statement->execute( [ 'site_id' => $site_id ] );

		$row = $statement->fetch( PDO::FETCH_ASSOC );

		if ( ! \is_array( $row ) ) {
			return null;
		}

		return [
			'adminURL'        => self::string( $row['adminURL'] ?? '' ),
			'adminUsername'   => self::string( $row['adminUsername'] ?? '' ),
			'privateKey'      => self::string( $row['privateKey'] ?? '' ),
			'isOpenSSLActive' => self::string( $row['isOpenSSLActive'] ?? '' ),
			'randomSignature' => self::string( $row['randomSignature'] ?? '' ),
			'httpAuth'        => self::string( $row['httpAuth'] ?? '' ),
		];
	}

	/**
	 * Get the URLs of all sites.
	 *
	 * @return array<int, string> URLs keyed by InfiniteWP site ID.
	 * @throws RuntimeException When the database cannot be read.
	 */
	public function get_site_urls(): array {
		$statement = $this->pdo()->query(
			<<<'SQL'
			SELECT
				siteID,
				URL
			FROM
				iwp_sites
			ORDER BY
				siteID
			SQL
		);

		$urls = [];

		if ( false === $statement ) {
			return $urls;
		}

		foreach ( $statement->fetchAll( PDO::FETCH_ASSOC ) as $row ) {
			if ( ! \is_array( $row ) ) {
				continue;
			}

			$urls[ (int) self::string( $row['siteID'] ?? '' ) ] = self::string( $row['URL'] ?? '' );
		}

		return $urls;
	}

	/**
	 * Normalize a site URL to compare it: without scheme, `www.` and trailing slash, in lowercase.
	 *
	 * For example `https://www.Example.com/blog/` becomes `example.com/blog`.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	public static function normalize_url( string $url ): string {
		$url = \strtolower( \trim( $url ) );
		$url = (string) \preg_replace( '#^https?://(www\.)?#', '', $url );

		return \rtrim( $url, '/' );
	}

	/**
	 * Get a string from a database or option value.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	private static function string( mixed $value ): string {
		return \is_string( $value ) || \is_int( $value ) ? (string) $value : '';
	}
}

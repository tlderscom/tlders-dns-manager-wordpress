<?php
namespace TLDers\Dns;

use WpOrg\Requests\Requests;

defined( 'ABSPATH' ) || exit;

/**
 * Parallel DNS-over-HTTPS (JSON API) client.
 */
final class Resolver {

	public const TYPES = array(
		'A'     => 1,
		'NS'    => 2,
		'CNAME' => 5,
		'SOA'   => 6,
		'MX'    => 15,
		'TXT'   => 16,
		'AAAA'  => 28,
		'SRV'   => 33,
		'CAA'   => 257,
	);

	private const RCODES = array( 0 => 'NOERROR', 1 => 'FORMERR', 2 => 'SERVFAIL', 3 => 'NXDOMAIN', 5 => 'REFUSED' );

	/** Public resolvers with a JSON DoH API. Filterable via "tlders_dns_resolvers". */
	public static function resolvers(): array {
		return apply_filters(
			'tlders_dns_resolvers',
			array(
				'google'     => array( 'label' => 'Google Public DNS', 'url' => 'https://dns.google/resolve' ),
				'cloudflare' => array( 'label' => 'Cloudflare 1.1.1.1', 'url' => 'https://cloudflare-dns.com/dns-query' ),
				'quad9'      => array( 'label' => 'Quad9', 'url' => 'https://dns.quad9.net:5053/dns-query' ),
				'adguard'    => array( 'label' => 'AdGuard DNS', 'url' => 'https://dns.adguard-dns.com/resolve' ),
			)
		);
	}

	/**
	 * Run many queries in parallel.
	 *
	 * @param array $queries id => [ resolver_key, name, type ]
	 * @return array id => [ ok, rcode, records[], error? ]
	 */
	public static function query_many( array $queries, int $cache_ttl = 60 ): array {
		$resolvers = self::resolvers();
		$results   = array();
		$requests  = array();

		foreach ( $queries as $id => [ $resolver, $name, $type ] ) {
			/** Answer a query without asking a resolver (tests, local overrides). Return [ ok, rcode, records[] ] or null. */
			$pre = apply_filters( 'tlders_dns_pre_query', null, $resolver, $name, $type );
			if ( is_array( $pre ) ) {
				$results[ $id ] = $pre + array( 'ok' => true, 'rcode' => 'NOERROR', 'records' => array(), 'ad' => false );
				continue;
			}
			$cache_key = 'tlders_dns_' . md5( $resolver . $name . $type );
			$cached    = $cache_ttl ? get_transient( $cache_key ) : false;
			if ( is_array( $cached ) ) {
				$results[ $id ] = $cached;
				continue;
			}
			$requests[ $id ] = array(
				'url'     => add_query_arg( array( 'name' => $name, 'type' => $type ), $resolvers[ $resolver ]['url'] ),
				'headers' => array( 'Accept' => 'application/dns-json' ),
				'type'    => Requests::GET,
				'_cache'  => $cache_key,
				'_type'   => $type,
			);
		}

		if ( $requests ) {
			$responses = Requests::request_multiple(
				array_map( static fn( $r ) => array_diff_key( $r, array_flip( array( '_cache', '_type' ) ) ), $requests ),
				array(
					'timeout'   => 8,
					'useragent' => 'TLDers/' . TLDERS_CORE_VERSION,
					'verify'    => ABSPATH . WPINC . '/certificates/ca-bundle.crt',
				)
			);

			foreach ( $responses as $id => $response ) {
				$result = self::parse( $response, $requests[ $id ]['_type'] );
				if ( $result['ok'] && $cache_ttl ) {
					set_transient( $requests[ $id ]['_cache'], $result, $cache_ttl );
				}
				$results[ $id ] = $result;
			}
		}
		return $results;
	}

	private static function parse( $response, string $type ): array {
		if ( ! is_object( $response ) || empty( $response->success ) || 200 !== (int) $response->status_code ) {
			return array( 'ok' => false, 'rcode' => null, 'records' => array(), 'error' => __( 'Resolver did not answer.', 'tlders-dns-manager' ) );
		}
		$json = json_decode( (string) $response->body, true );
		if ( ! is_array( $json ) || ! isset( $json['Status'] ) ) {
			return array( 'ok' => false, 'rcode' => null, 'records' => array(), 'error' => __( 'Invalid resolver response.', 'tlders-dns-manager' ) );
		}

		$want    = self::TYPES[ $type ] ?? 0;
		$records = array();
		foreach ( (array) ( $json['Answer'] ?? array() ) as $rr ) {
			if ( (int) ( $rr['type'] ?? 0 ) !== $want ) {
				continue; // Skip CNAME chain hops etc.
			}
			$records[] = array(
				'name' => rtrim( (string) $rr['name'], '.' ),
				'ttl'  => (int) ( $rr['TTL'] ?? 0 ),
				'data' => self::clean( (string) $rr['data'], $type ),
			);
		}
		usort( $records, static fn( $a, $b ) => strnatcmp( $a['data'], $b['data'] ) );

		return array(
			'ok'      => true,
			'rcode'   => self::RCODES[ (int) $json['Status'] ] ?? (string) $json['Status'],
			'records' => $records,
			'ad'      => ! empty( $json['AD'] ), // Resolver validated the answer with DNSSEC.
		);
	}

	private static function clean( string $data, string $type ): string {
		if ( 'TXT' === $type ) {
			// Join split strings: "v=spf1 ..." "include:..." -> one value.
			if ( preg_match_all( '/"((?:[^"\\\\]|\\\\.)*)"/', $data, $m ) && $m[1] ) {
				return stripcslashes( implode( '', $m[1] ) );
			}
			return trim( $data, '"' );
		}
		return preg_replace( '/\.(\s|$)/', '$1', strtolower( trim( $data ) ) );
	}
}

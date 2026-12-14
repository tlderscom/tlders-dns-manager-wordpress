<?php
namespace TLDers\Dns;

use TLDers\Core\Features;
use TLDers\Core\Domain;
use TLDers\Core\Module as Base;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

final class Module extends Base {

	public function slug(): string {
		return 'dns';
	}

	public function name(): string {
		return 'TLDers DNS Manager';
	}

	public function version(): string {
		return '0.2.2';
	}

	public function description(): string {
		return __( 'DNS lookup, record checks and resolver propagation.', 'tlders-dns-manager' );
	}

	public function shortcodes(): array {
		return array( 'tlders_dns_lookup', 'tlders_dns_propagation' );
	}

	public function free_features(): array {
		return array(
			__( 'DNS lookup of A, AAAA, CNAME, MX, NS, TXT, SOA, SRV and CAA', 'tlders-dns-manager' ),
			__( 'Propagation check across Google, Cloudflare, Quad9 and AdGuard', 'tlders-dns-manager' ),
			__( 'Expected-value matching, caching and rate limits', 'tlders-dns-manager' ),
			__( 'Shortcodes and blocks', 'tlders-dns-manager' ),
		);
	}

	public function pro_features(): array {
		return array(
			'dns.email' => array( 'label' => __( 'Email health check', 'tlders-dns-manager' ), 'description' => __( 'SPF, DKIM and DMARC are read, graded and explained, with the fix for each problem.', 'tlders-dns-manager' ) ),
			'dns.security' => array( 'label' => __( 'DNSSEC and CAA checks', 'tlders-dns-manager' ), 'description' => __( 'Shows whether a domain is DNSSEC-signed and which certificate authorities may issue for it.', 'tlders-dns-manager' ) ),
			'dns.monitor' => array( 'label' => __( 'DNS change monitoring', 'tlders-dns-manager' ), 'description' => __( 'Watch records hourly and get an email or webhook message when they change.', 'tlders-dns-manager' ) ),
			'dns.share' => array( 'label' => __( 'Shareable results and CSV', 'tlders-dns-manager' ), 'description' => __( 'A link that re-runs the same lookup, and a CSV download of the results.', 'tlders-dns-manager' ) ),
		);
	}

	public function settings_fields(): array {
		return array(
			'resolver'   => array(
				'type'    => 'select',
				'label'   => __( 'Lookup resolver', 'tlders-dns-manager' ),
				'default' => 'google',
				'options' => wp_list_pluck( Resolver::resolvers(), 'label' ),
			),
			'cache_secs' => array( 'type' => 'number', 'label' => __( 'Cache answers (seconds)', 'tlders-dns-manager' ), 'default' => 60, 'min' => 0 ),
			'rate_limit' => array( 'type' => 'number', 'label' => __( 'Checks per visitor per minute', 'tlders-dns-manager' ), 'default' => 20, 'min' => 1 ),
		);
	}

	public function init(): void {
		add_shortcode( 'tlders_dns_lookup', array( $this, 'shortcode_lookup' ) );
		add_shortcode( 'tlders_dns_propagation', array( $this, 'shortcode_propagation' ) );
		// TLDers Pro's domain health tool. Without Pro the shortcode renders nothing (never raw text).
		add_shortcode( 'tlders_dns_health', static fn( $atts ) => self::kses( (string) apply_filters( 'tlders_dns_health_html', '', (array) $atts ) ) );
	}

	public function register_routes(): void {
		$args = array(
			'domain' => array( 'required' => true, 'type' => 'string' ),
			'type'   => array( 'type' => 'string', 'default' => 'A' ),
		);
		$this->public_route( '/dns', array( $this, 'rest_lookup' ), $args );
		$this->public_route( '/dns/propagation', array( $this, 'rest_propagation' ), $args + array( 'expected' => array( 'type' => 'string' ) ) );
	}

	/** @return array{0:string,1:string}|WP_Error */
	private function parse_request( WP_REST_Request $request, bool $allow_all ) {
		$domain = Domain::normalize( (string) $request['domain'] );
		if ( is_wp_error( $domain ) ) {
			return $domain;
		}
		$type = strtoupper( (string) $request['type'] );
		if ( ! isset( Resolver::TYPES[ $type ] ) && ! ( $allow_all && 'ALL' === $type ) ) {
			return new WP_Error( 'tlders_bad_type', __( 'Unsupported record type.', 'tlders-dns-manager' ), array( 'status' => 400 ) );
		}
		return array( $domain, $type );
	}

	/** Lookup of one record type, or every supported type when type=ALL. */
	public function rest_lookup( WP_REST_Request $request ) {
		$parsed = $this->parse_request( $request, true );
		if ( is_wp_error( $parsed ) ) {
			return $parsed;
		}
		[ $domain, $type ] = $parsed;

		$resolver = (string) $this->setting( 'resolver' );
		$resolver = isset( Resolver::resolvers()[ $resolver ] ) ? $resolver : 'google';
		$types    = 'ALL' === $type ? array_keys( Resolver::TYPES ) : array( $type );
		$queries  = array();
		foreach ( $types as $t ) {
			if ( 'SRV' !== $t || 'ALL' !== $type ) { // SRV needs a _service._proto name; skip it in ALL mode.
				$queries[ $t ] = array( $resolver, $domain, $t );
			}
		}

		$answers = Resolver::query_many( $queries, (int) $this->setting( 'cache_secs' ) );
		return array(
			'domain'   => $domain,
			'resolver' => Resolver::resolvers()[ $resolver ]['label'],
			'results'  => $answers,
		);
	}

	/** Ask every public resolver and compare (optionally against an expected value). */
	public function rest_propagation( WP_REST_Request $request ) {
		$parsed = $this->parse_request( $request, false );
		if ( is_wp_error( $parsed ) ) {
			return $parsed;
		}
		[ $domain, $type ] = $parsed;
		$expected          = strtolower( trim( (string) $request['expected'] ) );

		$queries = array();
		foreach ( array_keys( Resolver::resolvers() ) as $key ) {
			$queries[ $key ] = array( $key, $domain, $type );
		}
		// Propagation must be fresh: no cache.
		$answers = Resolver::query_many( $queries, 0 );

		$out       = array();
		$sets      = array();
		$all_match = '' !== $expected;
		foreach ( $answers as $key => $answer ) {
			$values = wp_list_pluck( $answer['records'], 'data' );
			$match  = null;
			if ( '' !== $expected ) {
				// Match the full value, or just the target of MX/SRV-style values ("10 mail.example.com").
				$match     = $answer['ok'] && (bool) array_filter(
					array_map( 'strtolower', $values ),
					static fn( $v ) => $v === $expected || str_ends_with( $v, ' ' . rtrim( $expected, '.' ) )
				);
				$all_match = $all_match && $match;
			}
			if ( $answer['ok'] ) {
				$sets[] = implode( '|', $values );
			}
			$out[] = array_merge( $answer, array( 'resolver' => Resolver::resolvers()[ $key ]['label'], 'match' => $match ) );
		}

		return array(
			'domain'     => $domain,
			'type'       => $type,
			'expected'   => $expected,
			'answered'   => count( $sets ),
			'consistent' => count( $sets ) > 0 && count( array_unique( $sets ) ) === 1,
			'all_match'  => '' !== $expected ? $all_match : null,
			'resolvers'  => $out,
		);
	}

	private function type_select( bool $with_all ): string {
		$html = '<select name="type" aria-label="' . esc_attr__( 'Record type', 'tlders-dns-manager' ) . '">';
		if ( $with_all ) {
			$html .= '<option value="ALL">' . esc_html__( 'All', 'tlders-dns-manager' ) . '</option>';
		}
		foreach ( array_keys( Resolver::TYPES ) as $t ) {
			$html .= '<option>' . esc_html( $t ) . '</option>';
		}
		return $html . '</select>';
	}

	public function shortcode_lookup( $atts ): string {
		$this->enqueue_assets();
		$fields = '<input type="text" name="domain" placeholder="example.com" required aria-label="' . esc_attr__( 'Domain name', 'tlders-dns-manager' ) . '" spellcheck="false">' . $this->type_select( true );
		return self::kses( $this->tool_markup( 'tlders-dns-lookup', $fields, __( 'Lookup', 'tlders-dns-manager' ) ) );
	}

	public function shortcode_propagation( $atts ): string {
		$this->enqueue_assets();
		$fields = '<input type="text" name="domain" placeholder="example.com" required aria-label="' . esc_attr__( 'Domain name', 'tlders-dns-manager' ) . '" spellcheck="false">'
			. $this->type_select( false )
			. '<input type="text" name="expected" placeholder="' . esc_attr__( 'Expected value (optional)', 'tlders-dns-manager' ) . '" aria-label="' . esc_attr__( 'Expected value', 'tlders-dns-manager' ) . '" spellcheck="false">';
		return self::kses( $this->tool_markup( 'tlders-dns-propagation', $fields, __( 'Check propagation', 'tlders-dns-manager' ) ) );
	}

	protected function render_settings_extra(): void {
		/** TLDers Pro adds its tools for this plugin here. */
		do_action( 'tlders_dns_settings_extra', $this );
		foreach ( array_keys( $this->pro_features() ) as $id ) {
			if ( ! Features::can_use( $id ) ) {
				echo wp_kses( Features::locked( $id ), \TLDers\Core\Module::allowed_html() );
			}
		}
	}
}

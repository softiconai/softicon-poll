<?php
namespace ALPL_Poll;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Blocked voters, for every poll of the site: one per line on the dashboard's Settings tab, an email address, a whole
// email domain (@example.com, with its subdomains), a username, or an IP address or range (203.0.113.7, 203.0.113.0/24). A blocked voter
// sees the poll but cannot vote; the vote is refused on the server too.
class Ban {

	const OPTION = 'alpl_ban';
	const MAX    = 1000;

	public function __construct() {
		// before every other check, so a blocked voter is not asked to solve a CAPTCHA first
		add_filter( 'alpl_vote_check', array( $this, 'check' ), 4, 4 );
		add_filter( 'alpl_state', array( $this, 'state' ), 20, 2 );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	// the saved lines, sorted by kind
	private static function rules() {
		$rules = array(
			'emails'  => array(),
			'domains' => array(),
			'users'   => array(),
			'ips'     => array(),
		);
		foreach ( (array) get_option( self::OPTION, array() ) as $line ) {
			$kind = self::kind( (string) $line );
			if ( $kind ) {
				$rules[ $kind[0] ][] = $kind[1];
			}
		}
		return $rules;
	}

	// what one line is: array( kind, value to match ), or null when it is none of them
	private static function kind( $line ) {
		$line = strtolower( trim( $line ) );
		if ( '' === $line ) {
			return null;
		}
		if ( '@' === $line[0] ) {
			$domain = substr( $line, 1 );
			return preg_match( '/^[a-z0-9.-]+\.[a-z]{2,}$/', $domain ) ? array( 'domains', $domain ) : null;
		}
		if ( false !== strpos( $line, '@' ) ) {
			return is_email( $line ) ? array( 'emails', $line ) : null;
		}
		$parts = explode( '/', $line );
		if ( filter_var( $parts[0], FILTER_VALIDATE_IP ) && count( $parts ) <= 2 ) {
			$max = false !== strpos( $parts[0], ':' ) ? 128 : 32;
			if ( 1 === count( $parts ) ) {
				return array( 'ips', $parts[0] . '/' . $max );
			}
			return ctype_digit( $parts[1] ) && (int) $parts[1] <= $max ? array( 'ips', $parts[0] . '/' . (int) $parts[1] ) : null;
		}
		return sanitize_user( $line, true ) === $line ? array( 'users', $line ) : null;
	}

	// is this visitor blocked: the account's username or email, the email typed in the poll, the IP address
	public static function blocked( $email = '' ) {
		$rules = self::rules();
		if ( ! array_filter( $rules ) ) {
			return false;
		}
		$emails = array();
		$user   = wp_get_current_user();
		if ( $user->exists() ) {
			if ( in_array( strtolower( $user->user_login ), $rules['users'], true ) ) {
				return true;
			}
			$emails[] = strtolower( $user->user_email );
		}
		if ( '' !== $email ) {
			$emails[] = strtolower( $email );
		}
		foreach ( $emails as $address ) {
			if ( in_array( $address, $rules['emails'], true ) ) {
				return true;
			}
			// @example.com covers mail.example.com too
			$domain = substr( strrchr( $address, '@' ), 1 );
			foreach ( $rules['domains'] as $banned ) {
				if ( $domain === $banned || substr( $domain, -strlen( $banned ) - 1 ) === '.' . $banned ) {
					return true;
				}
			}
		}
		return $rules['ips'] && Votes::in_ranges( Votes::ip(), $rules['ips'] );
	}

	public function check( $result, $settings, $choices, $request ) {
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		$info  = $request->get_param( 'info' );
		$email = is_array( $info ) && isset( $info['email'] ) && is_string( $info['email'] ) ? sanitize_email( $info['email'] ) : '';
		if ( self::blocked( $email ) ) {
			return new \WP_Error( 'alpl_blocked', self::message(), array( 'status' => 403 ) );
		}
		return $result;
	}

	public function state( $state, $settings ) {
		if ( $state['open'] && $state['canVote'] && self::blocked() ) {
			$state['canVote']    = false;
			$state['canChange']  = false;
			$state['needsLogin'] = false;
			$state['message']    = self::message();
		}
		return $state;
	}

	private static function message() {
		return __( 'You cannot vote in this poll.', 'softicon-poll' );
	}

	public static function routes() {
		register_rest_route(
			Rest::NS,
			'/dashboard/settings/ban',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get' ),
					'permission_callback' => array( Contacts::class, 'admin' ),
				),
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'save' ),
					'permission_callback' => array( Contacts::class, 'admin' ),
					'args'                => array(
						'list' => array(
							'type'     => 'string',
							'required' => true,
						),
					),
				),
			)
		);
	}

	public static function get() {
		return rest_ensure_response(
			array(
				'list' => implode( "\n", (array) get_option( self::OPTION, array() ) ),
				'ip'   => Votes::ip(),
			)
		);
	}

	public static function save( \WP_REST_Request $request ) {
		$lines = array();
		foreach ( preg_split( '/[\r\n,]+/', (string) $request['list'] ) as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			if ( ! self::kind( $line ) ) {
				/* translators: %s: a line of the blocked voters list that is not an email, domain, username or IP address */
				return new \WP_Error( 'alpl_ban', sprintf( __( '"%s" is not an email, @domain, username or IP address.', 'softicon-poll' ), sanitize_text_field( $line ) ), array( 'status' => 400 ) );
			}
			$lines[] = sanitize_text_field( strtolower( $line ) );
		}
		$lines = array_values( array_unique( $lines ) );
		if ( count( $lines ) > self::MAX ) {
			/* translators: %d: the most lines the list can have */
			return new \WP_Error( 'alpl_ban', sprintf( __( 'The list can have up to %d lines.', 'softicon-poll' ), self::MAX ), array( 'status' => 400 ) );
		}
		update_option( self::OPTION, $lines, false );
		return self::get();
	}
}

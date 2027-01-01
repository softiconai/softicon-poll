<?php
namespace ALPL_Poll;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// CAPTCHA: Cloudflare Turnstile, hCaptcha or Google reCAPTCHA v3 before a vote is saved. The keys are set once on the
// dashboard's Settings tab, each poll turns it on in its Voting panel. The service's script is loaded only on pages
// with such a poll (src/voting.js), and the token is checked here with the service before the vote counts.
class Captcha {

	// the site-wide settings (the CAPTCHA keys); the name is from SoftIcon Poll Pro, where this began, so saved keys stay
	const OPTION    = 'alpl_pro';
	const PROVIDERS = array( 'turnstile', 'hcaptcha', 'recaptcha' );
	// the services' own check addresses, asked from the server when a vote comes in (readme: outside services);
	// CAPTCHA services the site owner turns on, not offloaded files
	// phpcs:disable PluginCheck.CodeAnalysis.Offloading.OffloadedContent
	const VERIFY = array(
		'turnstile' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
		'hcaptcha'  => 'https://api.hcaptcha.com/siteverify',
		'recaptcha' => 'https://www.google.com/recaptcha/api/siteverify',
	);
	// phpcs:enable PluginCheck.CodeAnalysis.Offloading.OffloadedContent
	// reCAPTCHA v3 scores from 0 (a bot) to 1 (a person)
	const MIN_SCORE = 0.5;

	public function __construct() {
		add_filter( 'alpl_view_config', array( $this, 'view_config' ), 10, 2 );
		add_filter( 'alpl_settings', array( $this, 'settings' ), 10, 2 );
		add_filter( 'alpl_vote_check', array( $this, 'check' ), 5, 4 );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function keys() {
		$saved = get_option( self::OPTION, array() );
		return wp_parse_args(
			is_array( $saved ) ? $saved : array(),
			array(
				'provider' => '',
				'siteKey'  => '',
				'secret'   => '',
			)
		);
	}

	// the service when its keys are set, else ''
	public static function provider() {
		$keys = self::keys();
		return in_array( $keys['provider'], self::PROVIDERS, true ) && '' !== $keys['siteKey'] && '' !== $keys['secret'] ? $keys['provider'] : '';
	}

	public function settings( $settings, $attributes ) {
		$settings['captcha'] = ! empty( $attributes['captcha'] ) && '' !== self::provider();
		return $settings;
	}

	public function view_config( $config, $settings ) {
		if ( ! empty( $settings['captcha'] ) ) {
			$config['captcha'] = array(
				'provider' => self::provider(),
				'key'      => self::keys()['siteKey'],
			);
		}
		return $config;
	}

	// first of the checks, before "Other" keeps its text
	public function check( $result, $settings, $choices, $request ) {
		// a vote confirmed by email passed the CAPTCHA when it was sent
		if ( is_wp_error( $result ) || empty( $settings['captcha'] ) || Rest::$confirmed ) {
			return $result;
		}
		$token = (string) $request->get_param( 'captcha' );
		return '' !== $token && self::verify( $token ) ? $result : new \WP_Error( 'alpl_captcha', __( 'Please confirm that you are not a robot, then vote again.', 'softicon-poll' ), array( 'status' => 403 ) );
	}

	private static function verify( $token ) {
		$keys     = self::keys();
		$provider = self::provider();
		$response = wp_remote_post(
			self::VERIFY[ $provider ],
			array(
				'timeout' => 10,
				'body'    => array(
					'secret'   => $keys['secret'],
					'response' => substr( $token, 0, 4096 ),
					'remoteip' => Votes::ip(),
				),
			)
		);
		if ( is_wp_error( $response ) ) {
			return false;
		}
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( empty( $data['success'] ) ) {
			return false;
		}
		// reCAPTCHA v3 always succeeds, the score and the action tell a person from a bot
		if ( 'recaptcha' === $provider ) {
			return isset( $data['score'] ) && (float) $data['score'] >= self::MIN_SCORE && ( ! isset( $data['action'] ) || 'vote' === $data['action'] );
		}
		return true;
	}

	public static function routes() {
		$admin = function () {
			return current_user_can( 'manage_options' );
		};
		register_rest_route(
			Rest::NS,
			'/dashboard/settings',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get' ),
					'permission_callback' => $admin,
				),
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'save' ),
					'permission_callback' => $admin,
					'args'                => array(
						'provider' => array(
							'type' => 'string',
							'enum' => array_merge( array( '' ), self::PROVIDERS ),
						),
						'siteKey'  => array( 'type' => 'string' ),
						// empty keeps the saved secret
						'secret'   => array( 'type' => 'string' ),
					),
				),
			)
		);
	}

	// the secret never leaves the server, only whether one is saved
	private static function public_settings() {
		$keys = self::keys();
		return array(
			'provider'  => $keys['provider'],
			'siteKey'   => $keys['siteKey'],
			'hasSecret' => '' !== $keys['secret'],
			'ready'     => '' !== self::provider(),
		);
	}

	public static function get() {
		return rest_ensure_response( self::public_settings() );
	}

	public static function save( \WP_REST_Request $request ) {
		$keys = self::keys();
		if ( null !== $request->get_param( 'provider' ) ) {
			$keys['provider'] = (string) $request->get_param( 'provider' );
		}
		if ( null !== $request->get_param( 'siteKey' ) ) {
			$keys['siteKey'] = trim( sanitize_text_field( $request->get_param( 'siteKey' ) ) );
		}
		$secret = trim( sanitize_text_field( (string) $request->get_param( 'secret' ) ) );
		if ( '' !== $secret ) {
			$keys['secret'] = $secret;
		}
		// no service, no keys
		if ( '' === $keys['provider'] ) {
			$keys['siteKey'] = '';
			$keys['secret']  = '';
		}
		update_option( self::OPTION, $keys, false );
		return rest_ensure_response( self::public_settings() );
	}
}

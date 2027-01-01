<?php
namespace ALPL_Poll;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// "Email me each vote": a short email per vote of a poll that asks for it, to the addresses under Manage → Settings
// (the site's admin email until they are set). Sent a moment after the vote (WP-Cron), so the voter never waits for
// the mail server. SoftIcon Poll Pro adds milestones, a weekly summary and the final results to the same addresses.
class Notify {

	const OPTION = 'alpl_email';
	const SEND   = 'alpl_vote_email';
	// plain text, also when an SMTP or template plugin would send HTML: the poll's texts are never markup
	const HEADERS = array( 'Content-Type: text/plain; charset=UTF-8' );

	public function __construct() {
		add_filter( 'alpl_settings', array( $this, 'settings' ), 10, 2 );
		add_action( 'alpl_vote_recorded', array( $this, 'queue' ), 20, 5 );
		add_action( self::SEND, array( __CLASS__, 'send' ), 10, 2 );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public function settings( $settings, $attributes ) {
		$settings['emailVotes'] = ! empty( $attributes['emailVotes'] );
		return $settings;
	}

	// the addresses to write to, checked
	public static function recipients() {
		$saved = get_option( self::OPTION, array() );
		$list  = isset( $saved['to'] ) ? (string) $saved['to'] : '';
		$to    = array_values( array_filter( array_map( 'sanitize_email', preg_split( '/[\s,;]+/', $list ) ), 'is_email' ) );
		return $to ? $to : array( get_option( 'admin_email' ) );
	}

	// after Contacts (priority 10) has saved the voter's details
	public function queue( $poll_id, $choices, $settings, $request, $voter ) {
		if ( ! empty( $settings['emailVotes'] ) ) {
			wp_schedule_single_event( time(), self::SEND, array( $poll_id, $voter ) );
		}
	}

	// the poll's subject line, "[Site] New vote: Question?"
	public static function subject( $label, $question ) {
		return sprintf( '[%1$s] %2$s: %3$s', wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), $label, wp_html_excerpt( $question, 80, '…' ) );
	}

	// the results as lines, most votes first: "Blue: 12 (40%)"; $results for one period (SoftIcon Poll Pro)
	public static function results_text( $poll_id, $info, $results = null ) {
		$texts   = Export::answer_texts( $info );
		$results = is_array( $results ) ? $results : Votes::results( $poll_id );
		$total   = array_sum( array_intersect_key( $results['counts'], $texts ) );
		$lines   = array();
		foreach ( $texts as $id => $text ) {
			$count             = isset( $results['counts'][ $id ] ) ? $results['counts'][ $id ] : 0;
			$lines[ $count ]   = isset( $lines[ $count ] ) ? $lines[ $count ] : array();
			$lines[ $count ][] = sprintf( '%1$s: %2$s (%3$s%%)', $text, number_format_i18n( $count ), $total ? number_format_i18n( round( $count / $total * 100 ) ) : 0 );
		}
		krsort( $lines );
		$out = array();
		foreach ( $lines as $group ) {
			$out = array_merge( $out, $group );
		}
		/* translators: %s: a number of people */
		$out[] = sprintf( _n( '%s person voted.', '%s people voted.', $results['voters'], 'softicon-poll' ), number_format_i18n( $results['voters'] ) );
		return implode( "\n", $out );
	}

	public static function send( $poll_id, $voter ) {
		$info = Export::poll( (string) $poll_id );
		if ( ! $info['settings'] || empty( $info['settings']['emailVotes'] ) ) {
			return;
		}
		$question = Export::plain( $info['settings']['question'] );
		$texts    = Export::answer_texts( $info );
		$log      = Votes::log_of( $poll_id, $voter );
		$lines    = array();
		if ( $log ) {
			$names = array_map( fn( $id ) => isset( $texts[ $id ] ) ? $texts[ $id ] : __( '(removed answer)', 'softicon-poll' ), $log['choices'] );
			/* translators: %s: the answers the voter chose */
			$lines[] = sprintf( __( 'Answer: %s', 'softicon-poll' ), implode( ', ', $names ) );
			$written = Other::text_of( $poll_id, $voter );
			if ( '' !== $written ) {
				/* translators: %s: what the voter wrote in "Other" */
				$lines[] = sprintf( __( 'Written answer: %s', 'softicon-poll' ), $written );
			}
			$user = $log['user'] ? get_userdata( $log['user'] ) : null;
			if ( $user ) {
				/* translators: %s: the voter's display name */
				$lines[] = sprintf( __( 'Account: %s', 'softicon-poll' ), $user->display_name );
			}
			$contact = Contacts::of( $poll_id, array( $voter ) );
			if ( isset( $contact[ $voter ] ) ) {
				$lines[] = trim( implode( ' ', array_filter( array( $contact[ $voter ]['name'], $contact[ $voter ]['email'] ? '<' . $contact[ $voter ]['email'] . '>' : '' ) ) ) );
				$lines   = array_values( array_filter( array_merge( $lines, Contacts::field_lines( $contact[ $voter ]['fields'] ) ), 'strlen' ) );
			}
			/* translators: %s: the date and time of the vote */
			$lines[] = sprintf( __( 'When: %s', 'softicon-poll' ), Export::when( $log['created'] ) );
		}
		$lines[] = '';
		$lines[] = __( 'Results so far:', 'softicon-poll' );
		$lines[] = self::results_text( $poll_id, $info );
		$lines[] = '';
		$lines[] = __( 'Every vote of this poll:', 'softicon-poll' ) . ' ' . Dashboard::url( 'polls' );
		if ( $info['post'] ) {
			/* translators: %s: the title of the page or post with the poll */
			$lines[] = sprintf( __( 'In: %s', 'softicon-poll' ), $info['post']['title'] ) . ( $info['post']['view'] ? ' ' . $info['post']['view'] : '' );
		}
		$lines[] = '';
		$lines[] = __( 'You get this email because "Email me each vote" is on in this poll\'s settings.', 'softicon-poll' );

		wp_mail( self::recipients(), self::subject( __( 'New vote', 'softicon-poll' ), $question ), implode( "\n", $lines ), self::HEADERS );
	}

	public static function routes() {
		register_rest_route(
			Rest::NS,
			'/dashboard/settings/email',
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
						'to' => array(
							'type'     => 'string',
							'required' => true,
						),
					),
				),
			)
		);
	}

	public static function get() {
		$saved = get_option( self::OPTION, array() );
		$data  = array(
			'to'       => isset( $saved['to'] ) ? (string) $saved['to'] : '',
			'fallback' => (string) get_option( 'admin_email' ),
		);
		// an add-on adds its own email settings (SoftIcon Poll Pro: milestones, weekly summary, final results)
		return rest_ensure_response( apply_filters( 'alpl_email_settings', $data, is_array( $saved ) ? $saved : array() ) );
	}

	public static function save( \WP_REST_Request $request ) {
		$parts = array_filter( array_map( 'trim', preg_split( '/[\s,;]+/', (string) $request['to'] ) ) );
		foreach ( $parts as $part ) {
			if ( ! is_email( $part ) ) {
				/* translators: %s: what was typed instead of an email address */
				return new \WP_Error( 'alpl_email', sprintf( __( '"%s" is not an email address.', 'softicon-poll' ), sanitize_text_field( $part ) ), array( 'status' => 400 ) );
			}
		}
		$saved       = get_option( self::OPTION, array() );
		$saved       = is_array( $saved ) ? $saved : array();
		$saved['to'] = implode( ', ', array_map( 'sanitize_email', $parts ) );
		update_option( self::OPTION, apply_filters( 'alpl_email_settings_save', $saved, $request ), false );
		return self::get();
	}
}

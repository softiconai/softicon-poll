<?php
namespace ALPL_Poll;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The voter's name and email, and the author's own fields (city, phone, a choice, a checkbox…): fields above the Vote button, saved with the vote in a table of their own, shown in the
// vote log and the votes CSV, and sent to a Mailchimp audience when the poll asks for it. Sending happens a moment
// later (WP-Cron), so a slow service never slows the vote; add-ons such as SoftIcon Poll Pro send to more places on
// the alpl_contact_saved action.
class Contacts {

	const DB_VERSION = '2';
	const DB_OPTION  = 'alpl_contacts_db';
	const MAILCHIMP  = 'alpl_mailchimp';
	const SEND       = 'alpl_send_contact';
	const MAX        = 100; // characters of a name
	const FIELDS     = 10; // fields of the author's own per poll
	const TYPES      = array( 'text', 'textarea', 'number', 'tel', 'date', 'select', 'checkbox' );

	// the vote being saved, from alpl_vote_check to alpl_vote_recorded
	private static $contact = null;

	public function __construct() {
		add_filter( 'alpl_settings', array( $this, 'settings' ), 10, 2 );
		add_filter( 'alpl_vote_check', array( $this, 'check' ), 10, 4 );
		add_action( 'alpl_vote_recorded', array( $this, 'record' ), 10, 5 );
		add_action( 'alpl_vote_deleted', array( __CLASS__, 'forget_voter' ), 10, 2 );
		add_action( 'alpl_votes_reset', array( __CLASS__, 'forget_poll' ) );
		add_action( self::SEND, array( __CLASS__, 'send' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_install' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'maybe_install' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'eraser' ) );
	}

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'alpl_contacts';
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta(
			'CREATE TABLE ' . self::table() . ' (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            poll_id varchar(32) NOT NULL,
            voter_hash char(32) NOT NULL,
            name varchar(100) NOT NULL DEFAULT \'\',
            email varchar(100) NOT NULL DEFAULT \'\',
            consent tinyint(1) NOT NULL DEFAULT 0,
            fields text NOT NULL,
            created datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY poll_voter (poll_id,voter_hash),
            KEY email (email)
        ) ' . $wpdb->get_charset_collate() . ';'
		);
		update_option( self::DB_OPTION, self::DB_VERSION, false );
	}

	public static function maybe_install() {
		if ( self::DB_VERSION !== get_option( self::DB_OPTION ) ) {
			self::install();
		}
	}

	// the author's own fields, checked: array( id, label, type, choices, required )
	public static function fields( $attributes ) {
		$items  = isset( $attributes['infoFields'] ) && is_array( $attributes['infoFields'] ) ? $attributes['infoFields'] : array();
		$fields = array();
		foreach ( $items as $item ) {
			$id    = is_array( $item ) && isset( $item['id'] ) ? Block::option_id( $item['id'] ) : '';
			$label = is_array( $item ) && isset( $item['label'] ) ? mb_substr( trim( sanitize_text_field( (string) $item['label'] ) ), 0, 100 ) : '';
			if ( '' === $id || '' === $label || isset( $fields[ $id ] ) ) {
				continue;
			}
			$type    = isset( $item['type'] ) && in_array( $item['type'], self::TYPES, true ) ? $item['type'] : 'text';
			$choices = array();
			if ( 'select' === $type ) {
				$lines   = isset( $item['choices'] ) && is_string( $item['choices'] ) ? preg_split( '/\r\n|\r|\n/', $item['choices'] ) : array();
				$choices = array_values( array_unique( array_filter( array_map( fn( $line ) => mb_substr( trim( sanitize_text_field( $line ) ), 0, 100 ), $lines ), 'strlen' ) ) );
				if ( ! $choices ) {
					continue;
				}
			}
			$fields[ $id ] = array(
				'id'       => $id,
				'label'    => $label,
				'type'     => $type,
				'choices'  => $choices,
				'required' => ! empty( $item['required'] ),
			);
			if ( count( $fields ) >= self::FIELDS ) {
				break;
			}
		}
		return array_values( $fields );
	}

	// the fields this poll asks for, or null
	public function settings( $settings, $attributes ) {
		$name   = ! empty( $attributes['askName'] );
		$email  = ! empty( $attributes['askEmail'] );
		$fields = self::fields( $attributes );
		if ( ! $name && ! $email && ! $fields ) {
			return $settings;
		}
		$settings['info'] = array(
			'name'      => $name,
			'email'     => $email,
			'fields'    => $fields,
			'required'  => ! isset( $attributes['infoRequired'] ) || (bool) $attributes['infoRequired'],
			'consent'   => isset( $attributes['consentText'] ) ? trim( sanitize_text_field( $attributes['consentText'] ) ) : '',
			'mailchimp' => $email && ! empty( $attributes['mailchimp'] ),
		);
		return $settings;
	}

	// what the form sent, checked; a WP_Error when a required field is empty or the email is not one
	public function check( $result, $settings, $choices, $request ) {
		self::$contact = null;
		if ( is_wp_error( $result ) || empty( $settings['info'] ) ) {
			return $result;
		}
		$info    = $settings['info'];
		$sent    = $request->get_param( 'info' );
		$sent    = is_array( $sent ) ? $sent : array();
		$name    = $info['name'] && isset( $sent['name'] ) && is_string( $sent['name'] ) ? mb_substr( trim( sanitize_text_field( $sent['name'] ) ), 0, self::MAX ) : '';
		$email   = $info['email'] && isset( $sent['email'] ) && is_string( $sent['email'] ) ? trim( $sent['email'] ) : '';
		$consent = ! empty( $sent['consent'] );

		if ( '' !== $email && ( ! is_email( $email ) || strlen( $email ) > 100 ) ) {
			return new \WP_Error( 'alpl_info', __( 'Please enter a valid email address.', 'softicon-poll' ), array( 'status' => 400 ) );
		}
		$email = sanitize_email( $email );
		$given = self::given_fields( $info, isset( $sent['fields'] ) && is_array( $sent['fields'] ) ? $sent['fields'] : array() );
		if ( is_wp_error( $given ) ) {
			return $given;
		}
		if ( $info['required'] && ( ( $info['name'] && '' === $name ) || ( $info['email'] && '' === $email ) ) ) {
			return new \WP_Error( 'alpl_info', $info['email'] && $info['name'] ? __( 'Please enter your name and email to vote.', 'softicon-poll' ) : ( $info['email'] ? __( 'Please enter your email to vote.', 'softicon-poll' ) : __( 'Please enter your name to vote.', 'softicon-poll' ) ), array( 'status' => 400 ) );
		}
		// with a consent box, the details are kept only when it is ticked; a required form needs it ticked
		if ( '' !== $info['consent'] && ! $consent ) {
			if ( $info['required'] ) {
				return new \WP_Error( 'alpl_info', __( 'Please tick the box to agree before you vote.', 'softicon-poll' ), array( 'status' => 400 ) );
			}
			return $result;
		}
		if ( '' !== $name || '' !== $email || $given ) {
			self::$contact = array(
				'name'    => $name,
				'email'   => $email,
				'consent' => '' !== $info['consent'] && $consent,
				'fields'  => $given,
			);
		}
		return $result;
	}

	// the author's fields as the voter filled them in: a list of array( label, value ), empty ones left out;
	// a WP_Error for a required one left empty or a value that doesn't fit
	private static function given_fields( $info, $sent ) {
		$given = array();
		foreach ( $info['fields'] as $field ) {
			$raw   = isset( $sent[ $field['id'] ] ) && is_scalar( $sent[ $field['id'] ] ) ? (string) $sent[ $field['id'] ] : '';
			$value = 'textarea' === $field['type'] ? mb_substr( trim( sanitize_textarea_field( $raw ) ), 0, 1000 ) : mb_substr( trim( sanitize_text_field( $raw ) ), 0, 200 );
			if ( 'checkbox' === $field['type'] ) {
				$value = in_array( $raw, array( '1', 'true', 'on' ), true ) ? __( 'Yes', 'softicon-poll' ) : '';
			}
			/* translators: %s: the field's label, like City */
			$wrong = sprintf( __( 'Please check the field "%s".', 'softicon-poll' ), $field['label'] );
			if ( '' !== $value && ( ( 'number' === $field['type'] && ! is_numeric( $value ) )
				|| ( 'date' === $field['type'] && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) )
				|| ( 'select' === $field['type'] && ! in_array( $value, $field['choices'], true ) ) ) ) {
				return new \WP_Error( 'alpl_info', $wrong, array( 'status' => 400 ) );
			}
			if ( '' === $value && $field['required'] ) {
				/* translators: %s: the field's label, like City */
				return new \WP_Error( 'alpl_info', sprintf( __( 'Please fill in "%s" to vote.', 'softicon-poll' ), $field['label'] ), array( 'status' => 400 ) );
			}
			if ( '' !== $value ) {
				$given[] = array( $field['label'], $value );
			}
		}
		return $given;
	}

	// a changed vote replaces the voter's earlier details
	public function record( $poll_id, $choices, $settings, $request, $voter ) {
		if ( ! self::$contact ) {
			return;
		}
		global $wpdb;
		self::forget_voter( $poll_id, $voter );
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- this plugin's own table
			self::table(),
			array(
				'poll_id'    => $poll_id,
				'voter_hash' => $voter,
				'name'       => self::$contact['name'],
				'email'      => self::$contact['email'],
				'consent'    => self::$contact['consent'] ? 1 : 0,
				'fields'     => self::$contact['fields'] ? wp_json_encode( self::$contact['fields'] ) : '',
				'created'    => current_time( 'mysql', true ),
			),
			array( '%s', '%s', '%s', '%s', '%d', '%s', '%s' )
		);
		$id            = (int) $wpdb->insert_id;
		self::$contact = null;
		// sent a moment later, so the vote is answered at once
		if ( $id && ( ! empty( $settings['info']['mailchimp'] ) || has_action( 'alpl_contact_saved' ) ) ) {
			wp_schedule_single_event( time(), self::SEND, array( $id ) );
		}
	}

	public static function get( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', self::table(), $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- this plugin's own table, read once per contact
	}

	// the voters' details of one poll as voter => array( name, email ), for the vote log and the export
	public static function of( $poll_id, $voters = null ) {
		global $wpdb;
		if ( is_array( $voters ) && ! $voters ) {
			return array();
		}
		$rows  = is_array( $voters )
			? $wpdb->get_results( $wpdb->prepare( 'SELECT voter_hash, name, email, fields FROM %i WHERE poll_id = %s AND voter_hash IN (' . implode( ', ', array_fill( 0, count( $voters ), '%s' ) ) . ')', self::table(), $poll_id, ...array_values( $voters ) ) ) // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- this plugin's own table, read on the dashboard only; one %s per voter, passed spread
			: $wpdb->get_results( $wpdb->prepare( 'SELECT voter_hash, name, email, fields FROM %i WHERE poll_id = %s', self::table(), $poll_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- this plugin's own table, read for an export only
		$found = array();
		foreach ( (array) $rows as $row ) {
			$found[ $row->voter_hash ] = array(
				'name'   => $row->name,
				'email'  => $row->email,
				'fields' => self::decode( isset( $row->fields ) ? $row->fields : '' ),
			);
		}
		return $found;
	}

	// the stored fields: a list of array( label, value )
	public static function decode( $json ) {
		$list = json_decode( (string) $json, true );
		return is_array( $list ) ? array_values( array_filter( $list, fn( $pair ) => is_array( $pair ) && 2 === count( $pair ) ) ) : array();
	}

	// one voter's fields as "City: Dhaka" lines
	public static function field_lines( $fields ) {
		return array_map( fn( $pair ) => $pair[0] . ': ' . $pair[1], (array) $fields );
	}

	public static function forget_voter( $poll_id, $voter ) {
		global $wpdb;
		$wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- this plugin's own table
			self::table(),
			array(
				'poll_id'    => $poll_id,
				'voter_hash' => $voter,
			),
			array( '%s', '%s' )
		);
	}

	public static function forget_poll( $poll_id ) {
		global $wpdb;
		$wpdb->delete( self::table(), array( 'poll_id' => $poll_id ), array( '%s' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- this plugin's own table
	}

	// WP-Cron, a moment after the vote: Mailchimp when the poll asks for it, then any add-on
	public static function send( $id ) {
		$contact = self::get( absint( $id ) );
		if ( ! $contact ) {
			return;
		}
		$info = Export::poll( $contact['poll_id'] );
		// only from a published poll: a draft's votes (its author previewing it) go nowhere
		if ( ! $info['settings'] || ! $info['post'] || 'publish' !== get_post_status( $info['post']['id'] ) ) {
			return;
		}
		if ( ! empty( $info['settings']['info']['mailchimp'] ) && '' !== $contact['email'] ) {
			self::mailchimp( $contact );
		}
		do_action( 'alpl_contact_saved', $contact, $info['settings'], $info['post'] );
	}

	/* ----- Mailchimp ----- */

	public static function mailchimp_options() {
		return wp_parse_args(
			get_option( self::MAILCHIMP, array() ),
			array(
				'key'    => '',
				'list'   => '',
				'double' => true,
				'name'   => '',
			)
		);
	}

	// the API's address comes from the key's data center, such as …-us21
	private static function mailchimp_url( $key, $path ) {
		$dc = substr( strrchr( $key, '-' ), 1 );
		return preg_match( '/^[a-z]+[0-9]+$/', (string) $dc ) ? 'https://' . $dc . '.api.mailchimp.com/3.0/' . $path : '';
	}

	private static function mailchimp_request( $key, $method, $path, $body = null ) {
		$url = self::mailchimp_url( $key, $path );
		if ( '' === $url ) {
			return new \WP_Error( 'alpl_mailchimp_key', __( 'This does not look like a Mailchimp API key. It ends with the data center, such as -us21.', 'softicon-poll' ) );
		}
		$response = wp_remote_request(
			$url,
			array(
				'method'  => $method,
				'timeout' => 10,
				'headers' => array(
					'Authorization' => 'Basic ' . base64_encode( 'softicon-poll:' . $key ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- HTTP Basic authentication
					'Content-Type'  => 'application/json',
				),
				'body'    => null === $body ? null : wp_json_encode( $body ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code = wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $code < 200 || $code >= 300 ) {
			$detail = is_array( $data ) && ! empty( $data['detail'] ) ? sanitize_text_field( $data['detail'] ) : (string) $code;
			/* translators: %s: Mailchimp's own error message */
			return new \WP_Error( 'alpl_mailchimp', sprintf( __( 'Mailchimp said: %s', 'softicon-poll' ), $detail ) );
		}
		return is_array( $data ) ? $data : array();
	}

	// adds or updates the member; with double opt-in a new member gets Mailchimp's confirmation email first
	public static function mailchimp( $contact ) {
		$options = self::mailchimp_options();
		if ( '' === $options['key'] || '' === $options['list'] ) {
			return;
		}
		$body = array(
			'email_address' => $contact['email'],
			'status_if_new' => $options['double'] ? 'pending' : 'subscribed',
		);
		if ( '' !== $contact['name'] ) {
			$body['merge_fields'] = array( 'FNAME' => $contact['name'] );
		}
		$result = self::mailchimp_request( $options['key'], 'PUT', 'lists/' . rawurlencode( $options['list'] ) . '/members/' . md5( strtolower( $contact['email'] ) ), $body );
		// a name field the audience does not have: once more without it
		if ( is_wp_error( $result ) && isset( $body['merge_fields'] ) ) {
			unset( $body['merge_fields'] );
			$result = self::mailchimp_request( $options['key'], 'PUT', 'lists/' . rawurlencode( $options['list'] ) . '/members/' . md5( strtolower( $contact['email'] ) ), $body );
		}
		if ( is_wp_error( $result ) ) {
			update_option( self::MAILCHIMP . '_error', $result->get_error_message() . ' (' . gmdate( 'Y-m-d H:i' ) . ' UTC)', false );
		} else {
			delete_option( self::MAILCHIMP . '_error' );
		}
	}

	public static function routes() {
		register_rest_route(
			Rest::NS,
			'/dashboard/settings/mailchimp',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'mailchimp_get' ),
					'permission_callback' => array( __CLASS__, 'admin' ),
				),
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'mailchimp_save' ),
					'permission_callback' => array( __CLASS__, 'admin' ),
					'args'                => array(
						'key'    => array( 'type' => 'string' ),
						'list'   => array( 'type' => 'string' ),
						'double' => array( 'type' => 'boolean' ),
					),
				),
			)
		);
	}

	public static function admin() {
		return current_user_can( 'manage_options' );
	}

	// the key never goes back to the browser
	public static function mailchimp_get() {
		$options = self::mailchimp_options();
		return rest_ensure_response(
			array(
				'hasKey' => '' !== $options['key'],
				'list'   => $options['list'],
				'name'   => $options['name'],
				'double' => (bool) $options['double'],
				'ready'  => '' !== $options['key'] && '' !== $options['list'],
				'error'  => (string) get_option( self::MAILCHIMP . '_error', '' ),
			)
		);
	}

	// checks the key and the audience with Mailchimp before saving; an empty key and audience turn it off
	public static function mailchimp_save( \WP_REST_Request $request ) {
		$options = self::mailchimp_options();
		$key     = trim( sanitize_text_field( (string) $request['key'] ) );
		$list    = trim( sanitize_text_field( (string) $request['list'] ) );
		$key     = '' !== $key ? $key : $options['key'];
		if ( '' === $list ) {
			delete_option( self::MAILCHIMP );
			delete_option( self::MAILCHIMP . '_error' );
			return self::mailchimp_get();
		}
		if ( '' === $key ) {
			return new \WP_Error( 'alpl_mailchimp_key', __( 'Please enter your Mailchimp API key.', 'softicon-poll' ), array( 'status' => 400 ) );
		}
		$audience = self::mailchimp_request( $key, 'GET', 'lists/' . rawurlencode( $list ) . '?fields=id,name' );
		if ( is_wp_error( $audience ) ) {
			return new \WP_Error( $audience->get_error_code(), $audience->get_error_message(), array( 'status' => 400 ) );
		}
		update_option(
			self::MAILCHIMP,
			array(
				'key'    => $key,
				'list'   => $list,
				'double' => null === $request['double'] ? (bool) $options['double'] : (bool) $request['double'],
				'name'   => isset( $audience['name'] ) ? sanitize_text_field( $audience['name'] ) : '',
			),
			false
		);
		delete_option( self::MAILCHIMP . '_error' );
		return self::mailchimp_get();
	}

	/* ----- Tools → Export / Erase Personal Data ----- */

	public function exporter( $exporters ) {
		$exporters['softicon-poll'] = array(
			'exporter_friendly_name' => __( 'SoftIcon Poll', 'softicon-poll' ),
			'callback'               => array( __CLASS__, 'export_personal' ),
		);
		return $exporters;
	}

	public function eraser( $erasers ) {
		$erasers['softicon-poll'] = array(
			'eraser_friendly_name' => __( 'SoftIcon Poll', 'softicon-poll' ),
			'callback'             => array( __CLASS__, 'erase_personal' ),
		);
		return $erasers;
	}

	public static function export_personal( $email ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id, poll_id, name, email, fields, created FROM %i WHERE email = %s LIMIT 500', self::table(), $email ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- this plugin's own table, a privacy request
		$data = array();
		foreach ( (array) $rows as $row ) {
			$info   = Export::poll( $row->poll_id );
			$extra  = array_map(
				fn( $pair ) => array(
					'name'  => $pair[0],
					'value' => $pair[1],
				),
				self::decode( $row->fields )
			);
			$data[] = array(
				'group_id'    => 'softicon-poll',
				'group_label' => __( 'Polls', 'softicon-poll' ),
				'item_id'     => 'alpl-contact-' . $row->id,
				'data'        => array_merge(
					array(
						array(
							'name'  => __( 'Poll', 'softicon-poll' ),
							'value' => $info['settings'] ? Export::plain( $info['settings']['question'] ) : $row->poll_id,
						),
						array(
							'name'  => __( 'Name', 'softicon-poll' ),
							'value' => $row->name,
						),
						array(
							'name'  => __( 'Email', 'softicon-poll' ),
							'value' => $row->email,
						),
						array(
							'name'  => __( 'Date', 'softicon-poll' ),
							'value' => Export::when( $row->created ),
						),
					),
					$extra
				),
			);
		}
		return array(
			'data' => $data,
			'done' => true,
		);
	}

	// the details go; the vote itself stays counted, it is not linked to the person any more
	public static function erase_personal( $email ) {
		global $wpdb;
		$removed = $wpdb->delete( self::table(), array( 'email' => $email ), array( '%s' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- this plugin's own table, a privacy request
		return array(
			'items_removed'  => (bool) $removed,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}
}

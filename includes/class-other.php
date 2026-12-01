<?php
namespace ALPL_Poll;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// "Other" answer: a last answer with a box to write in. It is an answer like the others (id "other", added to the
// poll's settings), so it is counted and shown in the results; what people write is kept in a table of its own, read
// on the dashboard's Polls tab (Written answers), in SoftIcon Poll Pro's Analytics and in the votes export.
class Other {

	const ID         = 'other';
	const MAX        = 200; // characters
	const DB_VERSION = '1';
	// the name is from SoftIcon Poll Pro, where this began, so its table is not made again
	const DB_OPTION = 'alpl_pro_db';

	// the text of the vote being saved, from alpl_vote_check to alpl_vote_recorded
	private static $text = null;

	public function __construct() {
		add_filter( 'alpl_settings', array( $this, 'settings' ), 10, 2 );
		add_filter( 'alpl_view_config', array( $this, 'view_config' ), 10, 2 );
		add_filter( 'alpl_vote_check', array( $this, 'check' ), 10, 4 );
		add_action( 'alpl_vote_recorded', array( $this, 'record' ), 10, 5 );
		add_action( 'alpl_votes_reset', array( __CLASS__, 'forget_poll' ) );
		add_action( 'alpl_vote_deleted', array( __CLASS__, 'forget_voter' ), 10, 2 );
		add_action( 'admin_init', array( __CLASS__, 'maybe_install' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'alpl_answers';
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta(
			'CREATE TABLE ' . self::table() . ' (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            poll_id varchar(32) NOT NULL,
            voter_hash char(32) NOT NULL,
            answer text NOT NULL,
            created datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY poll_created (poll_id,created)
        ) ' . $wpdb->get_charset_collate() . ';'
		);
		update_option( self::DB_OPTION, self::DB_VERSION, false );
	}

	public static function maybe_install() {
		if ( self::DB_VERSION !== get_option( self::DB_OPTION ) ) {
			self::install();
		}
	}

	public static function enabled( $attributes ) {
		return ! empty( $attributes['otherAnswer'] );
	}

	// the answer goes last; with "any number of answers" the limit grows with it
	public function settings( $settings, $attributes ) {
		if ( ! self::enabled( $attributes ) || in_array( self::ID, wp_list_pluck( $settings['options'], 'id' ), true ) ) {
			return $settings;
		}
		$label  = isset( $attributes['otherLabel'] ) ? trim( sanitize_text_field( $attributes['otherLabel'] ) ) : '';
		$before = count( $settings['options'] );

		$settings['options'][] = array(
			'id'    => self::ID,
			'text'  => esc_html( '' !== $label ? $label : __( 'Other', 'softicon-poll' ) ),
			'image' => array(),
		);
		if ( $settings['multiple'] && $settings['max'] >= $before ) {
			$settings['max'] = count( $settings['options'] );
		}
		$settings['other'] = true;
		return $settings;
	}

	public function view_config( $config, $settings ) {
		if ( ! empty( $settings['other'] ) ) {
			$config['other'] = array(
				'id'  => self::ID,
				'max' => self::MAX,
			);
		}
		return $config;
	}

	// "Other" needs its text; it is kept until the vote is saved
	public function check( $result, $settings, $choices, $request ) {
		self::$text = null;
		if ( is_wp_error( $result ) || empty( $settings['other'] ) || ! in_array( self::ID, $choices, true ) ) {
			return $result;
		}
		$text = trim( sanitize_textarea_field( (string) $request->get_param( 'other' ) ) );
		if ( '' === $text ) {
			return new \WP_Error( 'alpl_other_empty', __( 'Please write your answer.', 'softicon-poll' ), array( 'status' => 400 ) );
		}
		self::$text = mb_substr( $text, 0, self::MAX );
		return $result;
	}

	// a changed vote replaces the voter's earlier text
	public function record( $poll_id, $choices, $settings, $request, $voter ) {
		if ( empty( $settings['other'] ) ) {
			return;
		}
		global $wpdb;
		self::maybe_install();
		$wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- this plugin's own table
			self::table(),
			array(
				'poll_id'    => $poll_id,
				'voter_hash' => $voter,
			),
			array( '%s', '%s' )
		);
		if ( null !== self::$text && in_array( self::ID, $choices, true ) ) {
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- this plugin's own table
				self::table(),
				array(
					'poll_id'    => $poll_id,
					'voter_hash' => $voter,
					'answer'     => self::$text,
					'created'    => current_time( 'mysql', true ),
				),
				array( '%s', '%s', '%s', '%s' )
			);
		}
		self::$text = null;
	}

	// the texts of a period as voter => text, for the votes export; the text is saved a moment after the vote, so the
	// period is widened by a minute at its end
	public static function texts( $poll_id, $from, $to ) {
		global $wpdb;
		if ( self::DB_VERSION !== get_option( self::DB_OPTION ) ) {
			return array();
		}
		$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT voter_hash, answer FROM %i WHERE poll_id = %s AND created >= %s AND created < %s', self::table(), $poll_id, $from, gmdate( 'Y-m-d H:i:s', strtotime( $to . ' UTC' ) + MINUTE_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- this plugin's own table, read for an export only
		$texts = array();
		foreach ( (array) $rows as $row ) {
			$texts[ $row->voter_hash ] = $row->answer;
		}
		return $texts;
	}

	public static function routes() {
		$admin = function () {
			return current_user_can( 'manage_options' );
		};
		register_rest_route(
			Rest::NS,
			'/dashboard/answers/(?P<id>[a-z0-9]{6,32})',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'list_answers' ),
				'permission_callback' => $admin,
				'args'                => array(
					'page' => array(
						'type'    => 'integer',
						'minimum' => 1,
						'default' => 1,
					),
				),
			)
		);
		register_rest_route(
			Rest::NS,
			'/dashboard/answers/(?P<id>[a-z0-9]{6,32})/(?P<row>\d+)',
			array(
				'methods'             => \WP_REST_Server::DELETABLE,
				'callback'            => array( __CLASS__, 'delete_answer' ),
				'permission_callback' => $admin,
			)
		);
	}

	// newest first, 20 a page
	public static function list_answers( \WP_REST_Request $request ) {
		global $wpdb;
		self::maybe_install();
		$poll_id = Block::poll_id( $request['id'] );
		$page    = max( 1, (int) $request['page'] );
		$total   = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE poll_id = %s', self::table(), $poll_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- this plugin's own table, read on the dashboard only
		$rows    = $wpdb->get_results( $wpdb->prepare( 'SELECT id, answer, created FROM %i WHERE poll_id = %s ORDER BY id DESC LIMIT 20 OFFSET %d', self::table(), $poll_id, ( $page - 1 ) * 20 ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- this plugin's own table, read on the dashboard only
		$format  = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		$answers = array();
		foreach ( (array) $rows as $row ) {
			$answers[] = array(
				'id'   => (int) $row->id,
				'text' => $row->answer,
				'when' => wp_date( $format, strtotime( $row->created . ' UTC' ) ),
			);
		}
		return rest_ensure_response(
			array(
				'answers' => $answers,
				'total'   => $total,
				'pages'   => max( 1, (int) ceil( $total / 20 ) ),
			)
		);
	}

	// the text only; the vote for "Other" stays counted
	public static function delete_answer( \WP_REST_Request $request ) {
		global $wpdb;
		$wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- this plugin's own table
			self::table(),
			array(
				'id'      => (int) $request['row'],
				'poll_id' => Block::poll_id( $request['id'] ),
			),
			array( '%d', '%s' )
		);
		return rest_ensure_response( array( 'deleted' => true ) );
	}

	// the poll's texts go with its votes when they are reset in the editor
	// what these voters wrote, as voter => text (the vote log); one voter's text with text_of()
	public static function of( $poll_id, $voters ) {
		global $wpdb;
		if ( ! $voters || self::DB_VERSION !== get_option( self::DB_OPTION ) ) {
			return array();
		}
		$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT voter_hash, answer FROM %i WHERE poll_id = %s AND voter_hash IN (' . implode( ', ', array_fill( 0, count( $voters ), '%s' ) ) . ')', self::table(), $poll_id, ...array_values( $voters ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- this plugin's own table, read on the dashboard only; one %s per voter, passed spread
		$texts = array();
		foreach ( (array) $rows as $row ) {
			$texts[ $row->voter_hash ] = $row->answer;
		}
		return $texts;
	}

	public static function text_of( $poll_id, $voter ) {
		$texts = self::of( $poll_id, array( $voter ) );
		return isset( $texts[ $voter ] ) ? $texts[ $voter ] : '';
	}

	// a vote deleted in the vote log takes its text along
	public static function forget_voter( $poll_id, $voter ) {
		global $wpdb;
		if ( self::DB_VERSION === get_option( self::DB_OPTION ) ) {
			$wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- this plugin's own table
				self::table(),
				array(
					'poll_id'    => $poll_id,
					'voter_hash' => $voter,
				),
				array( '%s', '%s' )
			);
		}
	}

	public static function forget_poll( $poll_id ) {
		global $wpdb;
		if ( self::DB_VERSION === get_option( self::DB_OPTION ) ) {
			$wpdb->delete( self::table(), array( 'poll_id' => $poll_id ), array( '%s' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- this plugin's own table
		}
	}
}

<?php
namespace ALPL_Poll;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// One row per chosen answer, plus one ballot row per voter. A voter is a salted hash of the user id or
// the IP address, the address itself is never stored.
class Votes {

	const DB_VERSION = '2';
	const CACHE      = 'alpl_votes';
	// the ballot row's option id; answer ids are [a-z0-9] only, so it can't clash
	const BALLOT = '-';
	// a vote added by hand on the dashboard (votes counted on paper or at an event): its voter starts with x, a hash
	// never does (wp_hash() is hexadecimal)
	const BY_HAND     = 'x';
	const MAX_BY_HAND = 1000;

	public function __construct() {
		add_action( 'admin_init', array( __CLASS__, 'maybe_install' ) );
		// votes come in through REST: a site updated by itself may not have opened an admin page since
		add_action( 'rest_api_init', array( __CLASS__, 'maybe_install' ) );
		add_action( 'admin_init', array( $this, 'privacy_policy' ) );
	}

	// suggested text for the site's privacy policy (Settings > Privacy > Policy guide)
	public function privacy_policy() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$text = '<p>' . __( 'When you vote in a poll on this site, we save which answers you chose. To allow one vote per person, we also save a scrambled code made from your user account if you are logged in, or else from your IP address. Your IP address itself is not saved, and the code cannot be turned back into it.', 'softicon-poll' ) . '</p>'
			. '<p>' . __( 'If you are not logged in, your browser also gets a cookie named alpl_voted_ followed by the poll\'s id, for one year, so the site remembers that you voted. Polls that count each browser, so that people on one Wi-Fi can each vote, also set a cookie named alpl_browser with a random code, for one year. The votes stay on this site and are not sent to anyone else.', 'softicon-poll' ) . '</p>'
			. '<p>' . __( 'If a poll has an "Other" answer and you write your own, the text you write is saved on this site with your vote. If you are logged in, the site also saves which account voted, so its administrators can see it in the list of votes.', 'softicon-poll' ) . '</p>'
			. '<p>' . __( 'Some polls ask for your name and email address. What you enter is saved on this site with your vote. If the poll says so, your email address and name are also added to the site\'s mailing list at Mailchimp, which sends its own emails under its own privacy policy.', 'softicon-poll' ) . '</p>';
		// only while a CAPTCHA service is set up (includes/class-captcha.php)
		if ( '' !== Captcha::provider() ) {
			$text .= '<p>' . __( 'Some polls check that a person is voting with a CAPTCHA service. On those polls your browser loads the service\'s script, which may set its own cookies, and when you vote, the CAPTCHA answer and your IP address are sent to the service to be checked.', 'softicon-poll' ) . '</p>';
		}
		wp_add_privacy_policy_content( 'SoftIcon Poll', wp_kses_post( $text ) );
	}

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'alpl_votes';
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		// the unique key also answers "has this voter voted?" through its first two columns
		dbDelta(
			'CREATE TABLE ' . self::table() . ' (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            poll_id varchar(32) NOT NULL,
            option_id varchar(16) NOT NULL,
            voter_hash char(32) NOT NULL,
            user_id bigint(20) unsigned NOT NULL DEFAULT 0,
            created datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY poll_voter_option (poll_id,voter_hash,option_id),
            KEY poll_option (poll_id,option_id)
        ) ' . $wpdb->get_charset_collate() . ';'
		);

		update_option( 'alpl_db_version', self::DB_VERSION, false );
	}

	public static function maybe_install() {
		if ( self::DB_VERSION !== get_option( 'alpl_db_version' ) ) {
			self::install();
		}
	}

	// Cloudflare's addresses, https://www.cloudflare.com/ips/
	const CLOUDFLARE = array(
		'173.245.48.0/20',
		'103.21.244.0/22',
		'103.22.200.0/22',
		'103.31.4.0/22',
		'141.101.64.0/18',
		'108.162.192.0/18',
		'190.93.240.0/20',
		'188.114.96.0/20',
		'197.234.240.0/22',
		'198.41.128.0/17',
		'162.158.0.0/15',
		'104.16.0.0/13',
		'104.24.0.0/14',
		'172.64.0.0/13',
		'131.0.72.0/22',
		'2400:cb00::/32',
		'2606:4700::/32',
		'2803:f800::/32',
		'2405:b500::/32',
		'2405:8100::/32',
		'2a06:98c0::/29',
		'2c0f:f248::/32',
	);

	// the visitor's address. Behind Cloudflare every request comes from one of its servers, which would let
	// one visitor vote for the whole site; its header is used only when the request really comes from Cloudflare,
	// anyone else could fake it. Behind another proxy a site can return the real address with the filter.
	public static function ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

		if ( isset( $_SERVER['HTTP_CF_CONNECTING_IP'] ) && self::in_ranges( $ip, self::CLOUDFLARE ) ) {
			$visitor = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) );
			if ( filter_var( $visitor, FILTER_VALIDATE_IP ) ) {
				$ip = $visitor;
			}
		}

		$ip = apply_filters( 'alpl_voter_ip', $ip );
		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
	}

	// IPv4 and IPv6 CIDR ranges
	public static function in_ranges( $ip, $ranges ) {
		$address = filter_var( $ip, FILTER_VALIDATE_IP ) ? inet_pton( $ip ) : false;
		if ( false === $address ) {
			return false;
		}
		foreach ( $ranges as $range ) {
			list( $subnet, $bits ) = explode( '/', $range );
			$subnet                = inet_pton( $subnet );
			if ( false === $subnet || strlen( $subnet ) !== strlen( $address ) ) {
				continue;
			}
			$bytes = intdiv( (int) $bits, 8 );
			$rest  = (int) $bits % 8;
			if ( substr( $address, 0, $bytes ) !== substr( $subnet, 0, $bytes ) ) {
				continue;
			}
			if ( ! $rest ) {
				return true;
			}
			$mask = ( 0xff << ( 8 - $rest ) ) & 0xff;
			if ( ( ord( $address[ $bytes ] ) & $mask ) === ( ord( $subnet[ $bytes ] ) & $mask ) ) {
				return true;
			}
		}
		return false;
	}

	// an IPv6 visitor gets a whole /64 to pick addresses from, so the network counts as one address
	public static function network() {
		$ip = self::ip();
		if ( false !== strpos( $ip, ':' ) ) {
			$ip = inet_ntop( substr( inet_pton( $ip ), 0, 8 ) . str_repeat( "\0", 8 ) ) . '/64';
		}
		return $ip;
	}

	// polls that tell visitors apart by browser, not by network ("By browser"), filled in while their settings are read
	private static $browser = array();

	const BROWSER = 'alpl_browser';

	public static function by_browser( $poll_id ) {
		self::$browser[ (string) $poll_id ] = true;
	}

	// a random id for this browser, kept in a cookie for a year; made on the first request that needs it
	public static function browser_id() {
		$id = isset( $_COOKIE[ self::BROWSER ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::BROWSER ] ) ) : '';
		if ( preg_match( '/^[A-Za-z0-9]{32}$/', $id ) ) {
			return $id;
		}
		$id = wp_generate_password( 32, false );
		if ( ! headers_sent() ) {
			setcookie(
				self::BROWSER,
				$id,
				array(
					'expires'  => time() + YEAR_IN_SECONDS,
					'path'     => COOKIEPATH ? COOKIEPATH : '/',
					'domain'   => COOKIE_DOMAIN ? COOKIE_DOMAIN : '',
					'secure'   => is_ssl(),
					'httponly' => true,
					'samesite' => 'Lax',
				)
			);
		}
		$_COOKIE[ self::BROWSER ] = $id;
		return $id;
	}

	// logged-in visitors are counted by account, others by address (or by browser, when the poll says so, so that
	// people on one Wi-Fi each get a vote); the poll id in the hash keeps the same visitor from being linked across polls
	public static function voter( $poll_id ) {
		$user = get_current_user_id();
		if ( $user ) {
			$who = 'user:' . $user;
			// in a frame on another site the browser may not keep this site's cookies, so there the network counts
		} elseif ( isset( self::$browser[ (string) $poll_id ] ) && ! Embed::embedded() ) {
			$who = 'browser:' . self::browser_id();
		} else {
			$who = 'ip:' . self::network();
		}
		// an add-on may count the same visitor again later, such as once a day (alpl_voter)
		return apply_filters( 'alpl_voter', wp_hash( $who . '|' . $poll_id ), $poll_id, $who );
	}

	public static function cookie( $poll_id ) {
		return 'alpl_voted_' . $poll_id;
	}

	// signed, so a hand-made cookie can't unlock the results of a poll the visitor hasn't voted in
	public static function cookie_value( $poll_id ) {
		return wp_hash( 'voted|' . $poll_id );
	}

	public static function has_cookie( $poll_id ) {
		$name = self::cookie( $poll_id );
		return isset( $_COOKIE[ $name ] ) && hash_equals( self::cookie_value( $poll_id ), sanitize_text_field( wp_unslash( $_COOKIE[ $name ] ) ) );
	}

	// this visitor's answers in the polls given to prime(), for this request only
	private static $choices = array();

	// [] when this voter hasn't voted, else the answers, with the ballot row for a vote whose answers were removed
	public static function choices_of( $poll_id, $voter ) {
		if ( isset( self::$choices[ $poll_id . '|' . $voter ] ) ) {
			return self::$choices[ $poll_id . '|' . $voter ];
		}
		global $wpdb;
		return $wpdb->get_col( $wpdb->prepare( 'SELECT option_id FROM %i WHERE poll_id = %s AND voter_hash = %s', self::table(), $poll_id, $voter ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- per visitor, not worth caching
	}

	// false when the voter already has a ballot: of requests sent at the same time only the first gets one in
	public static function add( $poll_id, $voter, $choices ) {
		global $wpdb;
		self::$choices = array();
		$now           = current_time( 'mysql', true );
		// the account of a logged-in voter, for the vote log (a visitor's address is never saved); an anonymous poll
		// keeps none (alpl_vote_user)
		$user  = (int) apply_filters( 'alpl_vote_user', get_current_user_id(), $poll_id );
		$first = $wpdb->query( $wpdb->prepare( 'INSERT IGNORE INTO %i (poll_id, option_id, voter_hash, user_id, created) VALUES (%s, %s, %s, %d, %s)', self::table(), $poll_id, self::BALLOT, $voter, $user, $now ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- this plugin's own table
		if ( 1 !== $first ) {
			return false;
		}
		foreach ( $choices as $choice ) {
			$row = array(
				'poll_id'    => $poll_id,
				'option_id'  => $choice,
				'voter_hash' => $voter,
				'user_id'    => $user,
				'created'    => $now,
			);
			$wpdb->insert( self::table(), $row, array( '%s', '%s', '%s', '%d', '%s' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- this plugin's own table
		}
		wp_cache_delete( $poll_id, self::CACHE );
		return true;
	}

	// votes per answer and the number of people who voted (one ballot row each); with $since (UTC), only the votes from
	// then on, for a poll that starts over every day, week or month (not cached: a vote must show at once)
	public static function results( $poll_id, $since = '' ) {
		if ( '' !== (string) $since ) {
			global $wpdb;
			$rows   = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT option_id, COUNT(*) AS votes FROM %i WHERE poll_id = %s AND created >= %s GROUP BY option_id', self::table(), $poll_id, $since ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- this plugin's own table, per period
			$counts = array();
			foreach ( $rows as $row ) {
				$counts[ $row->option_id ] = (int) $row->votes;
			}
			$voters = isset( $counts[ self::BALLOT ] ) ? $counts[ self::BALLOT ] : 0;
			unset( $counts[ self::BALLOT ] );
			return array(
				'counts' => $counts,
				'voters' => $voters,
			);
		}
		$cached = wp_cache_get( $poll_id, self::CACHE );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT option_id, COUNT(*) AS votes FROM %i WHERE poll_id = %s GROUP BY option_id', self::table(), $poll_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- cached by keep()

		return self::keep( $poll_id, (array) $rows );
	}

	// one poll's counted rows into its results, kept in the cache for a minute
	private static function keep( $poll_id, $rows ) {
		$counts = array();
		foreach ( $rows as $row ) {
			$counts[ $row->option_id ] = (int) $row->votes;
		}
		$voters = isset( $counts[ self::BALLOT ] ) ? $counts[ self::BALLOT ] : 0;
		unset( $counts[ self::BALLOT ] );

		$results = array(
			'counts' => $counts,
			'voters' => $voters,
		);
		wp_cache_set( $poll_id, $results, self::CACHE, MINUTE_IN_SECONDS );
		return $results;
	}

	// this visitor's answers in the polls of one page, in one query; choices_of() answers from them after
	public static function prime( $poll_ids ) {
		global $wpdb;
		$poll_ids = array_values( array_unique( array_map( 'strval', (array) $poll_ids ) ) );
		if ( ! $poll_ids ) {
			return;
		}
		$voters = array();
		foreach ( $poll_ids as $poll_id ) {
			$voter                                    = self::voter( $poll_id );
			$voters[ $poll_id ]                       = $voter;
			self::$choices[ $poll_id . '|' . $voter ] = array();
		}
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT poll_id, option_id, voter_hash FROM %i WHERE poll_id IN (' . implode( ', ', array_fill( 0, count( $poll_ids ), '%s' ) ) . ') AND voter_hash IN (' . implode( ', ', array_fill( 0, count( $poll_ids ), '%s' ) ) . ')', self::table(), ...$poll_ids, ...array_values( $voters ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- per visitor, not worth caching; one %s per poll id and per voter, passed spread
		foreach ( (array) $rows as $row ) {
			// a voter hash is made with its poll's id, so it matches in its own poll only
			if ( isset( $voters[ $row->poll_id ] ) && $voters[ $row->poll_id ] === $row->voter_hash ) {
				self::$choices[ $row->poll_id . '|' . $row->voter_hash ][] = $row->option_id;
			}
		}
	}

	// the results of the polls not in the cache, in one query; results() answers from the cache after
	public static function prime_results( $poll_ids ) {
		global $wpdb;
		$poll_ids = array_values( array_unique( array_map( 'strval', (array) $poll_ids ) ) );
		$missing  = array_values( array_filter( $poll_ids, fn( $poll_id ) => ! is_array( wp_cache_get( $poll_id, self::CACHE ) ) ) );
		if ( ! $missing ) {
			return;
		}
		$rows    = $wpdb->get_results( $wpdb->prepare( 'SELECT poll_id, option_id, COUNT(*) AS votes FROM %i WHERE poll_id IN (' . implode( ', ', array_fill( 0, count( $missing ), '%s' ) ) . ') GROUP BY poll_id, option_id', self::table(), ...$missing ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- cached by keep(); one %s per poll id, passed spread
		$by_poll = array_fill_keys( $missing, array() );
		foreach ( (array) $rows as $row ) {
			$by_poll[ $row->poll_id ][] = $row;
		}
		foreach ( $by_poll as $poll_id => $poll_rows ) {
			self::keep( (string) $poll_id, $poll_rows );
		}
	}

	// the number of people who voted in each of these polls, in one query (the dashboard's Polls tab)
	public static function voters( $poll_ids ) {
		global $wpdb;
		$poll_ids = array_values( array_unique( array_map( 'strval', (array) $poll_ids ) ) );
		if ( ! $poll_ids ) {
			return array();
		}
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT poll_id, COUNT(*) AS voters FROM %i WHERE option_id = %s AND poll_id IN (' . implode( ', ', array_fill( 0, count( $poll_ids ), '%s' ) ) . ') GROUP BY poll_id', self::table(), self::BALLOT, ...$poll_ids ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- this plugin's own table, read on the dashboard only; one %s per poll id, passed spread

		$voters = array();
		foreach ( (array) $rows as $row ) {
			$voters[ $row->poll_id ] = (int) $row->voters;
		}
		return $voters;
	}

	// one voter's ballot and answers, before a changed vote is saved again
	public static function forget( $poll_id, $voter ) {
		global $wpdb;
		self::$choices = array();
		$wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- this plugin's own table
			self::table(),
			array(
				'poll_id'    => $poll_id,
				'voter_hash' => $voter,
			),
			array( '%s', '%s' )
		);
		wp_cache_delete( $poll_id, self::CACHE );
	}

	// votes counted elsewhere, for one answer: each is a voter of its own, so the results and the voter count both grow
	public static function add_by_hand( $poll_id, $option_id, $count ) {
		global $wpdb;
		$count = max( 1, min( self::MAX_BY_HAND, (int) $count ) );
		$now   = current_time( 'mysql', true );
		$user  = get_current_user_id();
		$rows  = array();
		$args  = array();
		for ( $i = 0; $i < $count; $i++ ) {
			$voter = self::BY_HAND . substr( md5( wp_generate_uuid4() ), 0, 31 );
			foreach ( array( self::BALLOT, $option_id ) as $option ) {
				$rows[] = '(%s, %s, %s, %d, %s)';
				array_push( $args, $poll_id, $option, $voter, $user, $now );
			}
		}
		$wpdb->query( $wpdb->prepare( 'INSERT INTO %i (poll_id, option_id, voter_hash, user_id, created) VALUES ' . implode( ', ', $rows ), self::table(), ...$args ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- this plugin's own table; one placeholder group per row, passed spread
		self::$choices = array();
		wp_cache_delete( $poll_id, self::CACHE );
		return $count;
	}

	// one page of the vote log, newest first: array( voter, user, created, choices )
	public static function log( $poll_id, $page, $per_page ) {
		global $wpdb;
		$ballots = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT voter_hash, user_id, created FROM %i WHERE poll_id = %s AND option_id = %s ORDER BY created DESC, id DESC LIMIT %d OFFSET %d', self::table(), $poll_id, self::BALLOT, $per_page, ( max( 1, $page ) - 1 ) * $per_page ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- this plugin's own table, read on the dashboard only
		if ( ! $ballots ) {
			return array();
		}
		$voters = wp_list_pluck( $ballots, 'voter_hash' );
		$rows   = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT voter_hash, option_id FROM %i WHERE poll_id = %s AND option_id != %s AND voter_hash IN (' . implode( ', ', array_fill( 0, count( $voters ), '%s' ) ) . ') ORDER BY id', self::table(), $poll_id, self::BALLOT, ...$voters ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- this plugin's own table, read on the dashboard only; one %s per voter, passed spread
		$chosen = array();
		foreach ( $rows as $row ) {
			$chosen[ $row->voter_hash ][] = (string) $row->option_id;
		}
		$log = array();
		foreach ( $ballots as $ballot ) {
			$log[] = array(
				'voter'   => $ballot->voter_hash,
				'user'    => (int) $ballot->user_id,
				'created' => $ballot->created,
				'choices' => isset( $chosen[ $ballot->voter_hash ] ) ? $chosen[ $ballot->voter_hash ] : array(),
			);
		}
		return $log;
	}

	// one voter's ballot: array( user, created, choices ), or null
	public static function log_of( $poll_id, $voter ) {
		global $wpdb;
		$rows = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT option_id, user_id, created FROM %i WHERE poll_id = %s AND voter_hash = %s ORDER BY id', self::table(), $poll_id, $voter ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- this plugin's own table, read once per email
		if ( ! $rows ) {
			return null;
		}
		return array(
			'user'    => (int) $rows[0]->user_id,
			'created' => $rows[0]->created,
			'choices' => array_values( array_diff( array_map( 'strval', wp_list_pluck( $rows, 'option_id' ) ), array( self::BALLOT ) ) ),
		);
	}

	public static function by_hand( $voter ) {
		return 0 === strpos( (string) $voter, self::BY_HAND );
	}

	public static function reset( $poll_id ) {
		global $wpdb;
		self::$choices = array();
		$wpdb->delete( self::table(), array( 'poll_id' => $poll_id ), array( '%s' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- this plugin's own table
		wp_cache_delete( $poll_id, self::CACHE );
		// add-ons remove their own data of the poll too
		do_action( 'alpl_votes_reset', $poll_id );
	}
}

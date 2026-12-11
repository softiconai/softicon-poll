<?php
namespace ALPL_Poll;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Moving from WP-Polls, YOP Poll or Democracy Poll: each of their polls becomes a poll under Poll → All Polls, with its
// question, answers, multiple choice, closed state and end date, and its vote counts (as votes added by hand, dated the
// day the poll was made: the other plugins keep addresses, which this plugin never stores). Their tables are only read.
// After the old plugin is turned off, its shortcodes in posts ([poll id="3"], [democracy id="2"], [yop_poll id="1"])
// show the imported poll, so no post has to be edited.
class Import {

	const MAP   = 'alpl_imported'; // source => array( old id => poll post id )
	const BATCH = 20; // polls per request

	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
		// after the other plugins have added theirs: only a tag nobody uses is taken
		add_action( 'init', array( $this, 'shortcodes' ), 20 );
	}

	// what each source calls its tables and shortcodes
	private static function sources() {
		global $wpdb;
		return array(
			'wp-polls'  => array(
				'name'  => 'WP-Polls',
				'table' => $wpdb->prefix . 'pollsq',
				'tags'  => array( 'poll' ),
			),
			'yop-poll'  => array(
				'name'  => 'YOP Poll',
				'table' => $wpdb->prefix . 'yoppoll_polls',
				'tags'  => array( 'yop_poll', 'yop-poll' ),
			),
			'democracy' => array(
				'name'  => 'Democracy Poll',
				'table' => $wpdb->prefix . 'democracy_q',
				'tags'  => array( 'democracy' ),
			),
		);
	}

	public function routes() {
		$admin = function () {
			return current_user_can( 'manage_options' );
		};
		register_rest_route(
			Rest::NS,
			'/dashboard/import',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'found' ),
					'permission_callback' => $admin,
				),
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'run' ),
					'permission_callback' => $admin,
					'args'                => array(
						'source' => array(
							'type'     => 'string',
							'required' => true,
							'enum'     => array_keys( self::sources() ),
						),
						'votes'  => array(
							'type'    => 'boolean',
							'default' => true,
						),
					),
				),
			)
		);
	}

	private static function has_table( $table ) {
		global $wpdb;
		return $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- asked on the dashboard only
	}

	private static function map() {
		$map = get_option( self::MAP, array() );
		return is_array( $map ) ? $map : array();
	}

	// the polls of each source on this site, and how many are already imported (a deleted import counts as not)
	public static function found() {
		global $wpdb;
		$map   = self::map();
		$found = array();
		foreach ( self::sources() as $key => $source ) {
			if ( ! self::has_table( $source['table'] ) ) {
				continue;
			}
			$done    = 0;
			$entries = isset( $map[ $key ] ) ? (array) $map[ $key ] : array();
			foreach ( $entries as $post_id ) {
				$done += get_post( $post_id ) ? 1 : 0;
			}
			$found[] = array(
				'key'      => $key,
				'name'     => $source['name'],
				'polls'    => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $source['table'] ) ), // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- another plugin's table, read on the dashboard only
				'imported' => $done,
			);
		}
		return rest_ensure_response( array( 'sources' => $found ) );
	}

	// the next polls of a source not imported yet; the dashboard asks again while more is true
	public static function run( \WP_REST_Request $request ) {
		$key     = (string) $request['source'];
		$sources = self::sources();
		if ( ! isset( $sources[ $key ] ) || ! self::has_table( $sources[ $key ]['table'] ) ) {
			return new \WP_Error( 'alpl_import', __( 'No polls of this plugin were found.', 'softicon-poll' ), array( 'status' => 404 ) );
		}
		$map  = self::map();
		$done = isset( $map[ $key ] ) ? (array) $map[ $key ] : array();
		// an import deleted since may be made again
		$done = array_filter( $done, fn( $post_id ) => (bool) get_post( $post_id ) );
		// polls with fewer than two answers, left out once
		$skipped = isset( $map['skipped'][ $key ] ) ? array_map( 'absint', (array) $map['skipped'][ $key ] ) : array();

		$polls   = call_user_func( array( __CLASS__, 'read_' . str_replace( '-', '_', $key ) ), array_merge( array_keys( $done ), $skipped ) );
		$more    = count( $polls ) > self::BATCH;
		$polls   = array_slice( $polls, 0, self::BATCH );
		$created = 0;
		$votes   = 0;
		foreach ( $polls as $poll ) {
			$post_id = self::create( $poll, ! empty( $request['votes'] ) );
			if ( $post_id ) {
				$done[ $poll['old'] ] = $post_id;
				++$created;
				$votes += ! empty( $request['votes'] ) ? $poll['voters'] : 0;
			} else {
				$skipped[] = $poll['old'];
			}
		}
		$map[ $key ]            = $done;
		$map['skipped'][ $key ] = array_values( array_unique( $skipped ) );
		update_option( self::MAP, $map, false );
		return rest_ensure_response(
			array(
				'created' => $created,
				'votes'   => $votes,
				'more'    => $more,
			)
		);
	}

	/* ----- reading the other plugins' tables: each poll as array( old, question, answers( text => votes ), voters,
	 * multiple, max, closed, end (timestamp or 0), date (timestamp) ) ----- */

	// ids to leave out, never empty (0 is no poll's id), for a NOT IN list of %d placeholders
	private static function skip_ids( $skip ) {
		return array_merge( array( 0 ), array_map( 'absint', $skip ) );
	}

	public static function read_wp_polls( $skip ) {
		global $wpdb;
		$skip      = self::skip_ids( $skip );
		$questions = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE pollq_id NOT IN (' . implode( ',', array_fill( 0, count( $skip ), '%d' ) ) . ') ORDER BY pollq_id LIMIT %d', array_merge( array( $wpdb->prefix . 'pollsq' ), $skip, array( self::BATCH + 1 ) ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- another plugin's table, read once to import; one %d per skipped id
		$polls     = array();
		foreach ( (array) $questions as $q ) {
			$rows    = $wpdb->get_results( $wpdb->prepare( 'SELECT polla_answers, polla_votes FROM %i WHERE polla_qid = %d ORDER BY polla_aid', $wpdb->prefix . 'pollsa', $q['pollq_id'] ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- another plugin's table, read once to import
			$answers = array();
			foreach ( (array) $rows as $row ) {
				$answers[] = array( $row['polla_answers'], (int) $row['polla_votes'] );
			}
			$polls[] = array(
				'old'      => (int) $q['pollq_id'],
				'question' => $q['pollq_question'],
				'answers'  => $answers,
				'voters'   => (int) $q['pollq_totalvoters'],
				'multiple' => (int) $q['pollq_multiple'] > 0,
				'max'      => (int) $q['pollq_multiple'],
				'closed'   => 1 !== (int) $q['pollq_active'],
				'end'      => (int) $q['pollq_expiry'],
				'date'     => (int) $q['pollq_timestamp'],
			);
		}
		return $polls;
	}

	public static function read_democracy( $skip ) {
		global $wpdb;
		$skip      = self::skip_ids( $skip );
		$questions = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE id NOT IN (' . implode( ',', array_fill( 0, count( $skip ), '%d' ) ) . ') ORDER BY id LIMIT %d', array_merge( array( $wpdb->prefix . 'democracy_q' ), $skip, array( self::BATCH + 1 ) ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- another plugin's table, read once to import; one %d per skipped id
		$polls     = array();
		foreach ( (array) $questions as $q ) {
			$rows    = $wpdb->get_results( $wpdb->prepare( 'SELECT answer, votes FROM %i WHERE qid = %d ORDER BY aorder, aid', $wpdb->prefix . 'democracy_a', $q['id'] ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- another plugin's table, read once to import
			$answers = array();
			foreach ( (array) $rows as $row ) {
				$answers[] = array( $row['answer'], (int) $row['votes'] );
			}
			$polls[] = array(
				'old'      => (int) $q['id'],
				'question' => $q['question'],
				'answers'  => $answers,
				'voters'   => (int) $q['users_voted'],
				'multiple' => (int) $q['multiple'] > 0,
				'max'      => (int) $q['multiple'] > 1 ? (int) $q['multiple'] : 0,
				'closed'   => ! (int) $q['open'],
				'end'      => (int) $q['end'],
				'date'     => (int) $q['added'],
			);
		}
		return $polls;
	}

	// YOP keeps several questions in a poll: each question becomes a poll of its own, named "Poll — question"
	public static function read_yop_poll( $skip ) {
		global $wpdb;
		$skip      = self::skip_ids( $skip );
		$prefix    = $wpdb->prefix . 'yoppoll_';
		$questions = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE status != 'deleted' AND id NOT IN (" . implode( ',', array_fill( 0, count( $skip ), '%d' ) ) . ') ORDER BY id LIMIT %d', array_merge( array( $prefix . 'polls' ), $skip, array( self::BATCH + 1 ) ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- another plugin's table, read once to import; one %d per skipped id
		$polls     = array();
		foreach ( (array) $questions as $poll ) {
			$meta     = self::yop_meta( $poll['meta_data'] );
			$options  = isset( $meta['options']['poll'] ) && is_array( $meta['options']['poll'] ) ? $meta['options']['poll'] : array();
			$elements = $wpdb->get_results( $wpdb->prepare( "SELECT id, etext, meta_data FROM %i WHERE poll_id = %d AND etype LIKE %s AND status != 'deleted' ORDER BY sorder, id", $prefix . 'elements', $poll['id'], $wpdb->esc_like( 'question-' ) . '%' ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- another plugin's table, read once to import
			$element  = $elements ? $elements[0] : null;
			if ( ! $element ) {
				$polls[] = array(
					'old'     => (int) $poll['id'],
					'answers' => array(),
				);
				continue;
			}
			$emeta   = self::yop_meta( $element['meta_data'] );
			$rows    = $wpdb->get_results( $wpdb->prepare( "SELECT stext, total_submits FROM %i WHERE element_id = %d AND status != 'deleted' ORDER BY sorder, id", $prefix . 'subelements', $element['id'] ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- another plugin's table, read once to import
			$answers = array();
			foreach ( (array) $rows as $row ) {
				$answers[] = array( $row['stext'], (int) $row['total_submits'] );
			}
			$end     = isset( $options['endDateOption'], $options['endDateCustom'] ) && 'custom' === $options['endDateOption'] ? strtotime( (string) $options['endDateCustom'] ) : 0;
			$polls[] = array(
				'old'      => (int) $poll['id'],
				'question' => '' !== trim( (string) $element['etext'] ) ? $element['etext'] : $poll['name'],
				'answers'  => $answers,
				'voters'   => (int) $poll['total_submits'],
				'multiple' => isset( $emeta['allowMultipleAnswers'] ) && 'yes' === $emeta['allowMultipleAnswers'],
				'max'      => isset( $emeta['multipleAnswersMaxim'] ) ? (int) $emeta['multipleAnswersMaxim'] : 0,
				'closed'   => 'published' !== $poll['status'],
				'end'      => $end ? $end : 0,
				'date'     => strtotime( $poll['added_date'] . ' UTC' ),
			);
		}
		return $polls;
	}

	private static function yop_meta( $raw ) {
		// another plugin's data: no objects are made from it
		$meta = is_string( $raw ) && is_serialized( $raw ) ? @unserialize( trim( $raw ), array( 'allowed_classes' => false ) ) : $raw; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize -- YOP Poll's own serialized meta, read without classes
		if ( is_string( $meta ) ) {
			$meta = json_decode( $meta, true );
		}
		return is_array( $meta ) ? $meta : array();
	}

	/* ----- making the poll ----- */

	// a poll under All Polls with the old poll's settings and counts; its id, or 0 when it has fewer than two answers
	private static function create( $poll, $with_votes ) {
		$answers = array();
		foreach ( $poll['answers'] as $i => $answer ) {
			$text = Block::option_text( wp_strip_all_tags( html_entity_decode( (string) $answer[0], ENT_QUOTES, 'UTF-8' ) ) );
			if ( '' !== $text ) {
				$answers[] = array(
					'id'    => 'o' . ( $i + 1 ),
					'text'  => esc_html( $text ),
					'votes' => max( 0, (int) $answer[1] ),
				);
			}
		}
		if ( count( $answers ) < 2 ) {
			return 0;
		}
		$question = trim( wp_strip_all_tags( html_entity_decode( (string) $poll['question'], ENT_QUOTES, 'UTF-8' ) ) );
		$attrs    = array(
			'pollId'   => strtolower( wp_generate_password( 12, false ) ),
			'question' => esc_html( $question ),
			'options'  => array_map(
				fn( $answer ) => array(
					'id'   => $answer['id'],
					'text' => $answer['text'],
				),
				$answers
			),
		);
		if ( $poll['multiple'] ) {
			$attrs['multiple'] = true;
			if ( $poll['max'] > 1 && $poll['max'] < count( $answers ) ) {
				$attrs['maxChoices'] = $poll['max'];
			}
		}
		if ( $poll['closed'] ) {
			$attrs['closed'] = true;
		}
		if ( $poll['end'] > 0 ) {
			$attrs['endDate'] = wp_date( 'Y-m-d\TH:i:s', $poll['end'] );
		}
		$post_id = self::insert( $attrs, '' !== $question ? $question : __( 'Imported poll', 'softicon-poll' ) );
		if ( ! $post_id ) {
			return 0;
		}
		if ( $with_votes ) {
			self::add_votes( $attrs['pollId'], $answers, $poll['voters'], $poll['date'] ? $poll['date'] : time() );
		}
		return (int) $post_id;
	}

	// a published poll under All Polls with these block attributes (SoftIcon Poll Pro's poll files use it too); its id or 0
	public static function insert( $attrs, $title ) {
		$post_id = wp_insert_post(
			array(
				'post_type'    => Shortcode::TYPE,
				'post_status'  => 'publish',
				'post_title'   => wp_html_excerpt( $title, 100, '…' ),
				'post_content' => wp_slash( serialize_block( self::block( $attrs ) ) ),
			),
			true
		);
		return is_wp_error( $post_id ) ? 0 : (int) $post_id;
	}

	private static function block( $attrs ) {
		return array(
			'blockName'    => Block::NAME,
			'attrs'        => $attrs,
			'innerBlocks'  => array(),
			'innerHTML'    => '',
			'innerContent' => array(),
		);
	}

	// The counts as voters of their own. With one answer each, a voter per vote. With several, as many voters as the old
	// plugin counted, each answer's votes spread over different voters (an answer never has more votes than voters).
	public static function add_votes( $poll_id, $answers, $voters, $when ) {
		global $wpdb;
		$total  = array_sum( wp_list_pluck( $answers, 'votes' ) );
		$most   = $answers ? max( wp_list_pluck( $answers, 'votes' ) ) : 0;
		$voters = max( $most, min( $voters > 0 ? $voters : $total, $total ) );
		if ( ! $voters ) {
			return;
		}
		$ballots = array_fill( 0, $voters, array() );
		$slot    = 0;
		foreach ( $answers as $answer ) {
			for ( $n = 0; $n < $answer['votes']; $n++ ) {
				$ballots[ $slot % $voters ][] = $answer['id'];
				++$slot;
			}
		}
		$created = gmdate( 'Y-m-d H:i:s', $when );
		foreach ( array_chunk( $ballots, 500 ) as $chunk ) {
			$rows = array();
			$args = array();
			foreach ( $chunk as $choices ) {
				$voter = Votes::BY_HAND . substr( md5( wp_generate_uuid4() ), 0, 31 );
				foreach ( array_merge( array( Votes::BALLOT ), array_unique( $choices ) ) as $option ) {
					$rows[] = '(%s, %s, %s, %d, %s)';
					array_push( $args, $poll_id, $option, $voter, 0, $created );
				}
			}
			$wpdb->query( $wpdb->prepare( 'INSERT INTO %i (poll_id, option_id, voter_hash, user_id, created) VALUES ' . implode( ', ', $rows ), Votes::table(), ...$args ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- this plugin's own table; one placeholder group per row, passed spread
		}
		wp_cache_delete( $poll_id, Votes::CACHE );
	}

	/* ----- the old shortcodes ----- */

	public function shortcodes() {
		$map = self::map();
		foreach ( self::sources() as $key => $source ) {
			if ( empty( $map[ $key ] ) ) {
				continue;
			}
			foreach ( $source['tags'] as $tag ) {
				// the old plugin is still on: its own shortcode stays
				if ( shortcode_exists( $tag ) ) {
					continue;
				}
				add_shortcode(
					$tag,
					function ( $atts ) use ( $key ) {
						$map     = self::map();
						$old     = is_array( $atts ) && isset( $atts['id'] ) ? absint( $atts['id'] ) : 0;
						$post_id = $old && isset( $map[ $key ][ $old ] ) ? (int) $map[ $key ][ $old ] : 0;
						$poll    = $post_id ? get_post( $post_id ) : null;
						return $poll && Shortcode::TYPE === $poll->post_type && 'publish' === $poll->post_status ? Shortcode::render_poll( $poll ) : '';
					}
				);
			}
		}
	}
}

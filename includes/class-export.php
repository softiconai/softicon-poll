<?php
namespace ALPL_Poll;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The CSV exports: every vote of a poll, a summary per answer, or all polls (the dashboard's Polls tab), and the poll
// and period helpers SoftIcon Poll Pro's Analytics shares. Everything is read from the votes table: one ballot row per
// voter (Votes::BALLOT) and one row per chosen answer, all with the UTC time of the vote.
class Export {

	const ACTION = 'alpl_export';
	const RANGES = array( '30', '7', 'today', '90', 'all', 'custom' );
	// rows read at a time for the votes export
	const CHUNK = 5000;

	public function __construct() {
		add_filter( 'alpl_dashboard_config', array( $this, 'config' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'export' ) );
	}

	// where the export links go; the nonce is checked in export()
	public function config( $config ) {
		$config['export'] = array(
			'url'    => admin_url( 'admin-post.php' ),
			'action' => self::ACTION,
			'nonce'  => wp_create_nonce( self::ACTION ),
		);
		return $config;
	}

	/* ----- the poll and the period ----- */

	// the poll's question and answers from its own post; null settings when the post or the block is gone
	public static function poll( $poll_id ) {
		$owner    = Block::owner( $poll_id );
		$post     = $owner ? get_post( $owner ) : null;
		$found    = $post ? Block::find( $post->ID, $poll_id ) : null;
		$settings = $found ? Block::settings( $found ) : null;
		$title    = $post ? self::plain( get_the_title( $post ) ) : '';
		return array(
			'settings' => $settings,
			'post'     => $post ? array(
				'id'    => (int) $post->ID,
				'title' => '' !== $title ? $title : __( '(no title)', 'softicon-poll' ),
				'edit'  => (string) get_edit_post_link( $post->ID, 'raw' ),
				'view'  => is_post_publicly_viewable( $post ) ? (string) get_permalink( $post ) : '',
			) : null,
		);
	}

	public static function plain( $html ) {
		return trim( html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES, 'UTF-8' ) );
	}

	// the first and the last vote, as UTC 'Y-m-d H:i:s', or null
	public static function span( $poll_id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT MIN(created) AS first, MAX(created) AS last FROM %i WHERE poll_id = %s AND option_id = %s', Votes::table(), $poll_id, Votes::BALLOT ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- this plugin's own table, read on the dashboard only
		return array(
			'first' => $row && $row->first ? $row->first : null,
			'last'  => $row && $row->last ? $row->last : null,
		);
	}

	// The period in the site's time zone: local midnight of the first day up to local midnight after the last day,
	// with its UTC bounds for the queries. "All time" starts on the day of the first vote.
	public static function period( $range, $from, $to, $first ) {
		$zone  = wp_timezone();
		$today = new \DateTimeImmutable( 'today', $zone );
		$range = in_array( $range, self::RANGES, true ) ? $range : '30';

		switch ( $range ) {
			case 'today':
				$start = $today;
				$end   = $today;
				break;
			case 'all':
				$start = $first ? ( new \DateTimeImmutable( $first, new \DateTimeZone( 'UTC' ) ) )->setTimezone( $zone )->setTime( 0, 0 ) : $today;
				$end   = $today;
				break;
			case 'custom':
				$start = self::day( $from, $zone );
				$end   = self::day( $to, $zone );
				$start = $start ? $start : $today->modify( '-29 days' );
				$end   = $end ? $end : $today;
				if ( $start > $end ) {
					list( $start, $end ) = array( $end, $start );
				}
				break;
			default:
				$start = $today->modify( '-' . ( (int) $range - 1 ) . ' days' );
				$end   = $today;
		}

		$days = (int) $start->diff( $end )->days + 1;
		$unit = $days <= 2 ? 'hour' : ( $days <= 120 ? 'day' : 'month' );
		$utc  = new \DateTimeZone( 'UTC' );
		$stop = $end->modify( '+1 day' );

		return array(
			'range' => $range,
			'start' => $start,
			'stop'  => $stop,
			'from'  => $start->setTimezone( $utc )->format( 'Y-m-d H:i:s' ),
			'to'    => $stop->setTimezone( $utc )->format( 'Y-m-d H:i:s' ),
			'days'  => $days,
			'unit'  => $unit,
		);
	}

	// a 'Y-m-d' from the date inputs as local midnight, or null
	public static function day( $value, $zone ) {
		if ( ! is_string( $value ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
			return null;
		}
		$date = \DateTimeImmutable::createFromFormat( '!Y-m-d', $value, $zone );
		return $date && $date->format( 'Y-m-d' ) === $value ? $date : null;
	}

	// a UTC 'Y-m-d H:i:s' in the site's date and time format
	public static function when( $utc ) {
		return $utc ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $utc . ' UTC' ) ) : '';
	}

	public static function period_label( $period ) {
		$format = get_option( 'date_format' );
		$first  = wp_date( $format, $period['start']->getTimestamp() );
		$last   = wp_date( $format, $period['stop']->modify( '-1 day' )->getTimestamp() );
		return $first === $last ? $first : $first . ' – ' . $last;
	}

	/* ----- CSV ----- */

	// admin-post.php?action=alpl_export&poll=<id>|all&type=votes|summary&range=…, from the Polls tab's links (all time) and
	// SoftIcon Poll Pro's Analytics tab (a period)
	public static function export() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to export polls.', 'softicon-poll' ), 403 );
		}
		check_admin_referer( self::ACTION );

		$poll  = isset( $_GET['poll'] ) ? sanitize_key( wp_unslash( $_GET['poll'] ) ) : '';
		$type  = isset( $_GET['type'] ) && 'summary' === $_GET['type'] ? 'summary' : 'votes';
		$range = isset( $_GET['range'] ) ? sanitize_key( wp_unslash( $_GET['range'] ) ) : 'all';
		$from  = isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : '';
		$to    = isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '';

		if ( 'all' === $poll ) {
			self::export_all();
		}
		$poll_id = Block::poll_id( $poll );
		if ( '' === $poll_id ) {
			wp_die( esc_html__( 'This poll was not found.', 'softicon-poll' ), 404 );
		}
		$info   = self::poll( $poll_id );
		$span   = self::span( $poll_id );
		$period = self::period( $range, $from, $to, $span['first'] );
		$name   = $info['settings'] ? sanitize_title( self::plain( $info['settings']['question'] ) ) : '';
		$name   = 'poll-' . ( '' !== $name ? substr( $name, 0, 40 ) : $poll_id ) . '-' . $type . '-' . $period['start']->format( 'Y-m-d' ) . '-to-' . $period['stop']->modify( '-1 day' )->format( 'Y-m-d' );

		$out = self::start_csv( $name );
		if ( 'summary' === $type ) {
			self::summary_rows( $out, $poll_id, $info, $period );
		} else {
			self::vote_rows( $out, $poll_id, $info, $period );
		}
		exit;
	}

	// the answers as id => text, in the poll's order
	public static function answer_texts( $info ) {
		$texts = array();
		if ( $info['settings'] ) {
			foreach ( $info['settings']['options'] as $index => $option ) {
				$text                   = self::plain( $option['text'] );
				$texts[ $option['id'] ] = '' !== $text ? $text : sprintf(
					/* translators: %d: the answer's number in the poll */
					__( 'Answer %d', 'softicon-poll' ),
					$index + 1
				);
			}
		}
		return $texts;
	}

	// One row per voter: the time of the vote, the answers, and a column per answer with 1 for the answers chosen.
	// A voter's rows share one time, so sorting by time and voter keeps them together across the chunks.
	public static function vote_rows( $out, $poll_id, $info, $period ) {
		global $wpdb;
		$texts   = self::answer_texts( $info );
		$removed = __( '(removed answer)', 'softicon-poll' );
		// what people wrote in "Other", by voter (one text each, a changed vote replaces it)
		$written = ! empty( $info['settings']['other'] ) ? Other::texts( $poll_id, $period['from'], $period['to'] ) : null;
		$head    = array_merge( array( __( 'Date and time', 'softicon-poll' ), __( 'Answers', 'softicon-poll' ) ), array_values( $texts ) );
		if ( null !== $written ) {
			$head[] = __( 'Written answer', 'softicon-poll' );
		}
		// the name and email voters gave (includes/class-contacts.php), and the account of a logged-in voter
		$contacts = ! empty( $info['settings']['info'] ) ? Contacts::of( $poll_id ) : null;
		// the author's own fields, one column each by their label now
		$labels = null !== $contacts ? wp_list_pluck( $info['settings']['info']['fields'], 'label' ) : array();
		if ( null !== $contacts ) {
			$head[] = __( 'Name', 'softicon-poll' );
			$head[] = __( 'Email', 'softicon-poll' );
			$head   = array_merge( $head, $labels );
		}
		// an add-on's own columns, such as SoftIcon Poll Pro's reasons: label => array( voter => value )
		$extra  = (array) apply_filters( 'alpl_export_extra', array(), $poll_id, $info, $period );
		$head   = array_merge( $head, array_keys( $extra ) );
		$head[] = __( 'Account', 'softicon-poll' );
		$users  = array();
		self::put( $out, $head );

		$format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		$flush  = function ( $group ) use ( $out, $texts, $removed, $format, $written, $contacts, $labels, $extra, &$users ) {
			if ( ! $group ) {
				return;
			}
			$chosen = array_values( array_filter( $group['options'], fn( $id ) => Votes::BALLOT !== $id ) );
			$names  = array_map( fn( $id ) => isset( $texts[ $id ] ) ? $texts[ $id ] : $removed, $chosen );
			$row    = array( wp_date( $format, strtotime( $group['created'] . ' UTC' ) ), implode( ' | ', $names ) );
			foreach ( array_keys( $texts ) as $id ) {
				$row[] = in_array( (string) $id, $chosen, true ) ? 1 : '';
			}
			if ( null !== $written ) {
				$row[] = isset( $written[ $group['voter'] ] ) ? $written[ $group['voter'] ] : '';
			}
			if ( null !== $contacts ) {
				$row[] = isset( $contacts[ $group['voter'] ] ) ? $contacts[ $group['voter'] ]['name'] : '';
				$row[] = isset( $contacts[ $group['voter'] ] ) ? $contacts[ $group['voter'] ]['email'] : '';
				$given = isset( $contacts[ $group['voter'] ] ) ? array_column( $contacts[ $group['voter'] ]['fields'], 1, 0 ) : array();
				foreach ( $labels as $label ) {
					$row[] = isset( $given[ $label ] ) ? $given[ $label ] : '';
				}
			}
			foreach ( $extra as $values ) {
				$row[] = isset( $values[ $group['voter'] ] ) ? $values[ $group['voter'] ] : '';
			}
			if ( Votes::by_hand( $group['voter'] ) ) {
				$row[] = __( 'Added by hand', 'softicon-poll' );
			} elseif ( $group['user'] ) {
				if ( ! isset( $users[ $group['user'] ] ) ) {
					$user                    = get_userdata( $group['user'] );
					$users[ $group['user'] ] = $user ? $user->user_login : '#' . $group['user'];
				}
				$row[] = $users[ $group['user'] ];
			} else {
				$row[] = '';
			}
			self::put( $out, $row );
		};

		$group  = null;
		$offset = 0;
		do {
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT voter_hash, option_id, user_id, created FROM %i WHERE poll_id = %s AND created >= %s AND created < %s ORDER BY created, voter_hash, id LIMIT %d OFFSET %d', Votes::table(), $poll_id, $period['from'], $period['to'], self::CHUNK, $offset ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- this plugin's own table, read for an export only
			$rows = (array) $rows;
			foreach ( $rows as $row ) {
				if ( ! $group || $group['voter'] !== $row->voter_hash || $group['created'] !== $row->created ) {
					$flush( $group );
					$group = array(
						'voter'   => $row->voter_hash,
						'user'    => (int) $row->user_id,
						'created' => $row->created,
						'options' => array(),
					);
				}
				$group['options'][] = (string) $row->option_id;
			}
			$offset += self::CHUNK;
			$full    = count( $rows ) === self::CHUNK;
		} while ( $full );
		$flush( $group );
	}

	// the votes per answer in the period, as a share of the voters, then the totals
	public static function summary_rows( $out, $poll_id, $info, $period ) {
		global $wpdb;
		$rows   = $wpdb->get_results( $wpdb->prepare( 'SELECT option_id, COUNT(*) AS votes FROM %i WHERE poll_id = %s AND created >= %s AND created < %s GROUP BY option_id', Votes::table(), $poll_id, $period['from'], $period['to'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- this plugin's own table, read for an export only
		$counts = array();
		foreach ( (array) $rows as $row ) {
			$counts[ (string) $row->option_id ] = (int) $row->votes;
		}
		$voters = isset( $counts[ Votes::BALLOT ] ) ? $counts[ Votes::BALLOT ] : 0;
		unset( $counts[ Votes::BALLOT ] );
		$texts = self::answer_texts( $info );

		$question = $info['settings'] ? self::plain( $info['settings']['question'] ) : '';
		self::put( $out, array( __( 'Question', 'softicon-poll' ), $question ) );
		self::put( $out, array( __( 'Period', 'softicon-poll' ), self::period_label( $period ) ) );
		self::put( $out, array() );
		self::put( $out, array( __( 'Answer', 'softicon-poll' ), __( 'Votes', 'softicon-poll' ), __( 'Percent of voters', 'softicon-poll' ) ) );
		$share = fn( $votes ) => $voters ? round( $votes / $voters * 100, 1 ) . '%' : '0%';
		foreach ( $texts as $id => $text ) {
			$votes = isset( $counts[ $id ] ) ? $counts[ $id ] : 0;
			self::put( $out, array( $text, $votes, $share( $votes ) ) );
			unset( $counts[ $id ] );
		}
		if ( $counts ) {
			self::put( $out, array( __( '(removed answers)', 'softicon-poll' ), array_sum( $counts ), $share( array_sum( $counts ) ) ) );
		}
		self::put( $out, array() );
		self::put( $out, array( __( 'Voters', 'softicon-poll' ), $voters ) );
	}

	// every poll on the dashboard's Polls tab, with its first and last vote
	public static function export_all() {
		global $wpdb;
		$polls = Dashboard::polls()->get_data();
		$ids   = wp_list_pluck( $polls['polls'], 'id' );
		$spans = array();
		if ( $ids ) {
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT poll_id, MIN(created) AS first, MAX(created) AS last FROM %i WHERE option_id = %s AND poll_id IN (' . implode( ', ', array_fill( 0, count( $ids ), '%s' ) ) . ') GROUP BY poll_id', Votes::table(), Votes::BALLOT, ...$ids ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- this plugin's own table, read for an export only; one %s per poll id, passed spread
			foreach ( (array) $rows as $row ) {
				$spans[ $row->poll_id ] = $row;
			}
		}

		$out = self::start_csv( 'polls-' . wp_date( 'Y-m-d' ) );
		self::put( $out, array( __( 'Question', 'softicon-poll' ), __( 'Where', 'softicon-poll' ), __( 'Type', 'softicon-poll' ), __( 'Status', 'softicon-poll' ), __( 'Voters', 'softicon-poll' ), __( 'First vote', 'softicon-poll' ), __( 'Last vote', 'softicon-poll' ), __( 'Shortcode', 'softicon-poll' ), __( 'Poll ID', 'softicon-poll' ) ) );
		foreach ( $polls['polls'] as $poll ) {
			$status = ! $poll['found'] ? __( 'Not found', 'softicon-poll' ) : ( $poll['open'] ? __( 'Open', 'softicon-poll' ) : __( 'Closed', 'softicon-poll' ) );
			$span   = isset( $spans[ $poll['id'] ] ) ? $spans[ $poll['id'] ] : null;
			self::put(
				$out,
				array(
					$poll['question'],
					$poll['post']['title'],
					$poll['post']['type'],
					$status,
					$poll['voters'],
					$span ? self::when( $span->first ) : '',
					$span ? self::when( $span->last ) : '',
					$poll['shortcode'],
					$poll['id'],
				)
			);
		}
		exit;
	}

	// the download's headers, and a BOM so Excel reads the answers as UTF-8
	public static function start_csv( $name ) {
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $name . '.csv' ) . '"' );
		header( 'X-Content-Type-Options: nosniff' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- streams the CSV to the browser, WP_Filesystem has no output stream
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- the BOM, on the same output stream
		return $out;
	}

	// a cell starting with = + - @ or a tab would run as a formula in a spreadsheet, so it gets a ' in front
	public static function put( $out, $cells ) {
		$cells = array_map(
			function ( $cell ) {
				$cell = (string) $cell;
				return preg_match( '/^[=+\-@\t\r]/', $cell ) ? "'" . $cell : $cell;
			},
			$cells
		);
		fputcsv( $out, $cells, ',', '"', '\\' );
	}
}

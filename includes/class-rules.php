<?php
namespace ALPL_Poll;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Voting rules: vote again every hour, day or week; start over every day, week or month (the poll shows only the votes
// of this period, earlier ones stay in Analytics and the CSV); change the vote while the poll is open; only some roles vote.
// SoftIcon Poll Pro adds a vote limit and the results rules on top, with the helpers below.
class Rules {

	const AGAIN = array( 'hour', 'day', 'week' );
	const START = array( 'day', 'week', 'month' );
	// shortest first
	const PERIODS = array( 'hour', 'day', 'week', 'month' );

	// poll id => how often its visitors vote again, filled in while its settings are read (alpl_settings), for voter()
	private static $again = array();

	public function __construct() {
		add_filter( 'alpl_settings', array( $this, 'settings' ), 10, 2 );
		add_filter( 'alpl_voter', array( $this, 'voter' ), 10, 3 );
		add_filter( 'alpl_cookie', array( $this, 'cookie' ), 10, 2 );
		add_filter( 'alpl_state', array( $this, 'state' ), 10, 2 );
	}

	public function settings( $settings, $attributes ) {
		$again = isset( $attributes['voteAgain'] ) && in_array( $attributes['voteAgain'], self::AGAIN, true ) ? $attributes['voteAgain'] : '';

		$start = isset( $attributes['startOver'] ) && in_array( $attributes['startOver'], self::START, true ) ? $attributes['startOver'] : '';

		$settings['voteAgain']  = $again;
		$settings['startOver']  = $start;
		$settings['since']      = $start ? self::since( $start ) : '';
		$settings['changeVote'] = ! empty( $attributes['changeVote'] );
		$settings['voteRoles']  = self::roles( $attributes, 'voteRoles' );
		$settings['voteCheck']  = isset( $attributes['voteCheck'] ) && 'browser' === $attributes['voteCheck'] ? 'browser' : 'network';

		if ( '' !== $settings['id'] && 'browser' === $settings['voteCheck'] ) {
			Votes::by_browser( $settings['id'] );
		}

		if ( '' !== $settings['id'] ) {
			self::$again[ $settings['id'] ] = self::shorter( $again, $start );
		}
		return $settings;
	}

	// of "vote again" and "start over", the one that comes round sooner: a new voter is made for each
	private static function shorter( $again, $start ) {
		if ( ! $again || ! $start ) {
			return $again ? $again : $start;
		}
		return array_search( $again, self::PERIODS, true ) <= array_search( $start, self::PERIODS, true ) ? $again : $start;
	}

	// when this day, week (from Monday) or month began in the site's time zone, as UTC for the votes table
	public static function since( $start ) {
		$now = new \DateTimeImmutable( 'now', wp_timezone() );
		if ( 'week' === $start ) {
			$now = $now->modify( 'monday this week' );
		} elseif ( 'month' === $start ) {
			$now = $now->modify( 'first day of this month' );
		}
		return $now->setTime( 0, 0 )->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
	}

	// a whole number from an attribute, within bounds
	public static function number( $attributes, $key, $min, $max, $fallback = 0 ) {
		if ( ! isset( $attributes[ $key ] ) || ! is_numeric( $attributes[ $key ] ) ) {
			return $fallback;
		}
		return max( $min, min( $max, (int) $attributes[ $key ] ) );
	}

	// role keys from an attribute, only roles that exist
	public static function roles( $attributes, $key ) {
		$roles = isset( $attributes[ $key ] ) && is_array( $attributes[ $key ] ) ? array_map( 'sanitize_key', $attributes[ $key ] ) : array();
		return array_values( array_intersect( $roles, array_keys( wp_roles()->get_names() ) ) );
	}

	public static function has_role( $roles ) {
		$user = wp_get_current_user();
		return $user->exists() && (bool) array_intersect( $roles, (array) $user->roles );
	}

	// the hour, day or week now, in the site's time zone
	private static function period( $again ) {
		$formats = array(
			'hour'  => 'Y-m-d H',
			'day'   => 'Y-m-d',
			'week'  => 'o-W',
			'month' => 'Y-m',
		);
		return wp_date( $formats[ $again ] );
	}

	// a new voter for each period, so the same visitor votes again in the next one
	public function voter( $hash, $poll_id, $who ) {
		$again = isset( self::$again[ $poll_id ] ) ? self::$again[ $poll_id ] : '';
		return $again ? wp_hash( $who . '|' . $poll_id . '|' . self::period( $again ) ) : $hash;
	}

	// the browser's "voted" cookie lasts a year, so polls that let people vote again count by account or address only
	public function cookie( $cookie, $settings ) {
		return empty( $settings['voteAgain'] ) && empty( $settings['startOver'] ) ? $cookie : false;
	}

	public function state( $state, $settings ) {
		// only these roles: others log in, or are told their account can't vote
		if ( ! empty( $settings['voteRoles'] ) && $state['open'] && ! $state['voted'] && ! self::has_role( $settings['voteRoles'] ) ) {
			$state['canVote'] = false;
			if ( is_user_logged_in() ) {
				$state['needsLogin'] = false;
				$state['message']    = __( 'Your account cannot vote in this poll.', 'softicon-poll' );
			} else {
				$state['needsLogin'] = true;
			}
			return $state;
		}

		// a change of vote, only when the vote is surely this visitor's (by account or cookie, not by address alone)
		if ( ! empty( $settings['changeVote'] ) && $state['open'] && $state['voted'] && $state['choices'] && ( empty( $settings['voteRoles'] ) || self::has_role( $settings['voteRoles'] ) ) ) {
			$state['canVote']   = true;
			$state['canChange'] = true;
		}

		$again = self::shorter( $settings['voteAgain'], $settings['startOver'] );
		if ( $state['voted'] && $again && $state['open'] && ! $state['canVote'] ) {
			$next             = array(
				'hour'  => __( 'You can vote again next hour.', 'softicon-poll' ),
				'day'   => __( 'You can vote again tomorrow.', 'softicon-poll' ),
				'week'  => __( 'You can vote again next week.', 'softicon-poll' ),
				'month' => __( 'You can vote again next month.', 'softicon-poll' ),
			);
			$state['message'] = __( 'Thanks for voting!', 'softicon-poll' ) . ' ' . $next[ $again ];
		}
		return $state;
	}
}

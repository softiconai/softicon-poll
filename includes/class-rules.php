<?php
namespace ALPL_Poll;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Voting rules: vote again every hour, day or week; change the vote while the poll is open; only some roles vote.
// SoftIcon Poll Pro adds a vote limit and the results rules on top, with the helpers below.
class Rules {

	const AGAIN = array( 'hour', 'day', 'week' );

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

		$settings['voteAgain']  = $again;
		$settings['changeVote'] = ! empty( $attributes['changeVote'] );
		$settings['voteRoles']  = self::roles( $attributes, 'voteRoles' );

		if ( '' !== $settings['id'] ) {
			self::$again[ $settings['id'] ] = $again;
		}
		return $settings;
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
			'hour' => 'Y-m-d H',
			'day'  => 'Y-m-d',
			'week' => 'o-W',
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
		return empty( $settings['voteAgain'] ) ? $cookie : false;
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

		if ( $state['voted'] && ! empty( $settings['voteAgain'] ) && $state['open'] && ! $state['canVote'] ) {
			$next             = array(
				'hour' => __( 'You can vote again next hour.', 'softicon-poll' ),
				'day'  => __( 'You can vote again tomorrow.', 'softicon-poll' ),
				'week' => __( 'You can vote again next week.', 'softicon-poll' ),
			);
			$state['message'] = __( 'Thanks for voting!', 'softicon-poll' ) . ' ' . $next[ $settings['voteAgain'] ];
		}
		return $state;
	}
}

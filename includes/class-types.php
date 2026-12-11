<?php
namespace ALPL_Poll;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Poll types besides answers the author writes: a rating (1 to 5 stars, or 3 to 10, or five faces) and Like / Dislike.
// Their answers are made here with fixed ids (r1…r10, up, down), so votes, results, the vote log and the CSV work as
// for any poll; the answers the author wrote stay in the block for switching back. Voting takes one click.
class Types {

	const TYPES = array( 'choice', 'rating', 'like' );
	const FACES = array( '😠', '🙁', '😐', '🙂', '😍' );

	public function __construct() {
		// before "Other" and the rules, which read the answers
		add_filter( 'alpl_settings', array( $this, 'settings' ), 5, 2 );
	}

	public static function type( $attributes ) {
		$type = isset( $attributes['pollType'] ) && is_string( $attributes['pollType'] ) ? $attributes['pollType'] : 'choice';
		return in_array( $type, self::TYPES, true ) ? $type : 'choice';
	}

	// stars: 3 to 10, faces: always 5
	public static function scale( $attributes ) {
		if ( 'emoji' === self::icon( $attributes ) ) {
			return 5;
		}
		return Rules::number( $attributes, 'ratingScale', 3, 10, 5 );
	}

	public static function icon( $attributes ) {
		return isset( $attributes['ratingIcon'] ) && 'emoji' === $attributes['ratingIcon'] ? 'emoji' : 'stars';
	}

	public function settings( $settings, $attributes ) {
		$type             = self::type( $attributes );
		$settings['type'] = $type;
		if ( 'choice' === $type ) {
			return $settings;
		}
		$settings['multiple'] = false;
		$settings['max']      = 1;
		$settings['options']  = 'rating' === $type ? self::rating_options( $attributes ) : self::like_options();
		if ( 'rating' === $type ) {
			$settings['scale'] = self::scale( $attributes );
		}
		return $settings;
	}

	public static function rating_options( $attributes ) {
		$scale   = self::scale( $attributes );
		$faces   = 'emoji' === self::icon( $attributes );
		$words   = array(
			__( 'Very bad', 'softicon-poll' ),
			__( 'Bad', 'softicon-poll' ),
			__( 'Okay', 'softicon-poll' ),
			__( 'Good', 'softicon-poll' ),
			__( 'Excellent', 'softicon-poll' ),
		);
		$options = array();
		for ( $i = 1; $i <= $scale; $i++ ) {
			$options[] = array(
				'id'    => 'r' . $i,
				/* translators: 1: a rating, like 4, 2: the highest rating, like 5 */
				'text'  => esc_html( $faces ? $words[ $i - 1 ] : sprintf( _n( '%1$d star out of %2$d', '%1$d stars out of %2$d', $i, 'softicon-poll' ), $i, $scale ) ),
				'image' => array(),
				'icon'  => $faces ? self::FACES[ $i - 1 ] : '★',
				// shown beside the icon in the results
				'short' => $faces ? '' : (string) $i,
				'link'  => '',
				'color' => '',
				'media' => null,
			);
		}
		return $options;
	}

	public static function like_options() {
		$options = array();
		foreach ( array(
			'up'   => array( '👍', __( 'Like', 'softicon-poll' ) ),
			'down' => array( '👎', __( 'Dislike', 'softicon-poll' ) ),
		) as $id => $item ) {
			$options[] = array(
				'id'    => $id,
				'text'  => esc_html( $item[1] ),
				'image' => array(),
				'icon'  => $item[0],
				'link'  => '',
				'color' => '',
				'media' => null,
			);
		}
		return $options;
	}
}

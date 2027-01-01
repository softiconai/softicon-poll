import { __, _n, sprintf } from '@wordpress/i18n';

// the answers of a rating or Like / Dislike poll, the same as includes/class-types.php makes them
export const FACES = [ '😠', '🙁', '😐', '🙂', '😍' ];

export const ratingScale = ( attributes ) => ( 'emoji' === attributes.ratingIcon ? 5 : Math.max( 3, Math.min( 10, parseInt( attributes.ratingScale, 10 ) || 5 ) ) );

// the slider's lowest and highest number, as includes/pro/class-kinds.php reads them
const clamp = ( value, min, max, fallback ) => {
	const number = parseInt( value, 10 );
	return Number.isNaN( number ) ? fallback : Math.max( min, Math.min( max, number ) );
};
export const rangeBounds = ( attributes ) => {
	const min = clamp( attributes.rangeMin, 0, 99, 1 );
	return [ min, Math.max( min + 1, clamp( attributes.rangeMax, 1, 100, 10 ) ) ];
};

export const typedOptions = ( attributes ) => {
	const type = attributes.pollType || 'choice';
	if ( 'like' === type ) {
		return [
			{ id: 'up', text: __( 'Like', 'softicon-poll' ), icon: '👍' },
			{ id: 'down', text: __( 'Dislike', 'softicon-poll' ), icon: '👎' },
		];
	}
	// SoftIcon Poll Pro's slider: each number is an answer (includes/pro/class-kinds.php)
	if ( 'range' === type ) {
		const [ min, max ] = rangeBounds( attributes );
		return Array.from( { length: max - min + 1 }, ( _, i ) => ( { id: 'v' + ( min + i ), text: String( min + i ) } ) );
	}
	// SoftIcon Poll Pro's 0 to 10 score (NPS): each number is an answer (includes/pro/class-kinds.php)
	if ( 'nps' === type ) {
		return Array.from( { length: 11 }, ( _, i ) => ( {
			id: 'n' + i,
			/* translators: %d: a score from 0 to 10 */
			text: sprintf( __( '%d out of 10', 'softicon-poll' ), i ),
			icon: String( i ),
			short: '',
		} ) );
	}
	// SoftIcon Poll Pro's written-answer poll: one box, kept like the "Other" answer
	if ( 'text' === type ) {
		return [ { id: 'other', text: __( 'Written answer', 'softicon-poll' ) } ];
	}
	if ( 'rating' !== type ) {
		return null;
	}
	const scale = ratingScale( attributes );
	const faces = 'emoji' === attributes.ratingIcon;
	// SoftIcon Poll Pro rates with hearts too
	const icon = 'hearts' === attributes.ratingIcon ? '♥' : '★';
	const words = [ __( 'Very bad', 'softicon-poll' ), __( 'Bad', 'softicon-poll' ), __( 'Okay', 'softicon-poll' ), __( 'Good', 'softicon-poll' ), __( 'Excellent', 'softicon-poll' ) ];
	return Array.from( { length: scale }, ( _, i ) => ( {
		id: 'r' + ( i + 1 ),
		text: faces ? words[ i ] : sprintf(
			/* translators: 1: a rating, like 4, 2: the highest rating, like 5 */
			_n( '%1$d star out of %2$d', '%1$d stars out of %2$d', i + 1, 'softicon-poll' ),
			i + 1,
			scale
		),
		icon: faces ? FACES[ i ] : icon,
		short: faces ? '' : String( i + 1 ),
	} ) );
};

export const pollTypes = [
	{ label: __( 'Answers', 'softicon-poll' ), value: 'choice' },
	{ label: __( 'Rating', 'softicon-poll' ), value: 'rating' },
	{ label: __( 'Like / Dislike', 'softicon-poll' ), value: 'like' },
];

export const ratingIcons = [
	{ label: __( 'Stars', 'softicon-poll' ), value: 'stars' },
	{ label: __( 'Faces', 'softicon-poll' ), value: 'emoji' },
];

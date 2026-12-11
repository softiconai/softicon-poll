// Voting extras on the page, on top of view.js through its events (alpl:ready, alpl:state, alpl:results,
// alpl:beforevote): the "Other" answer's box, the CAPTCHA, changing a vote and the voter's name and email.
// includes/class-other.php, class-captcha.php, class-rules.php and class-contacts.php put their settings in the poll's
// config and state.
import { __, sprintf } from '@wordpress/i18n';

/* ----- "Other" answer ----- */

const setupOther = ( poll ) => {
	const other = poll.config.other;
	const input = other && poll.inputs.find( ( item ) => other.id === item.value );
	if ( ! input ) {
		return;
	}
	const box = Object.assign( poll.el.ownerDocument.createElement( 'input' ), {
		type: 'text',
		className: 'alpl_other_text',
		maxLength: other.max,
		placeholder: __( 'Write your answer', 'softicon-poll' ),
		disabled: true,
	} );
	box.setAttribute( 'aria-label', __( 'Your answer', 'softicon-poll' ) );
	input.closest( '.alpl_option' ).classList.add( 'alpl_option_other' );
	input.closest( '.alpl_option' ).append( box );
	poll.otherBox = box;
	// the box can be typed in once "Other" is picked
	const sync = () => {
		box.disabled = ! input.checked || input.disabled;
		box.closest( '.alpl_option' ).classList.toggle( 'is-checked', input.checked );
	};
	poll.inputs.forEach( ( item ) => item.addEventListener( 'change', () => {
		sync();
		if ( input.checked && item === input ) {
			box.focus();
		}
	} ) );
	poll.otherSync = sync;
};

/* ----- CAPTCHA ----- */

const SCRIPTS = {
	turnstile: 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit',
	hcaptcha: 'https://js.hcaptcha.com/1/api.js?render=explicit',
	recaptcha: 'https://www.google.com/recaptcha/api.js?render=',
};
const loading = {};

// the service's script, once per page
const loadScript = ( { provider, key } ) => {
	if ( ! loading[ provider ] ) {
		loading[ provider ] = new Promise( ( resolve, reject ) => {
			const script = document.createElement( 'script' );
			script.src = SCRIPTS[ provider ] + ( 'recaptcha' === provider ? encodeURIComponent( key ) : '' );
			script.async = true;
			script.onerror = reject;
			script.onload = () => {
				const api = { turnstile: 'turnstile', hcaptcha: 'hcaptcha', recaptcha: 'grecaptcha' }[ provider ];
				// the scripts finish setting up a moment after they load
				const wait = () => ( window[ api ]?.render || window[ api ]?.ready ? resolve( window[ api ] ) : setTimeout( wait, 50 ) );
				wait();
			};
			document.head.append( script );
		} );
	}
	return loading[ provider ];
};

const setupCaptcha = async ( poll ) => {
	const captcha = poll.config.captcha;
	if ( ! captcha || poll.captchaBox || ! poll.state?.canVote ) {
		return;
	}
	const box = Object.assign( poll.el.ownerDocument.createElement( 'div' ), { className: 'alpl_captcha' } );
	poll.captchaBox = box;
	poll.form.querySelector( '.alpl_actions' ).before( box );
	try {
		const api = await loadScript( captcha );
		poll.captchaApi = api;
		if ( 'recaptcha' === captcha.provider ) {
			// v3 shows no box, only Google's badge; the token is asked for when voting
			box.textContent = __( 'Protected by reCAPTCHA.', 'softicon-poll' );
			box.classList.add( 'is-text' );
			return;
		}
		poll.captchaWidget = api.render( box, { sitekey: captcha.key } );
	} catch ( e ) {
		box.textContent = __( 'The anti-robot check could not be loaded. Please reload the page.', 'softicon-poll' );
		box.classList.add( 'is-text' );
	}
};

const captchaToken = async ( poll ) => {
	const { provider, key } = poll.config.captcha;
	const api = poll.captchaApi;
	if ( ! api ) {
		return '';
	}
	if ( 'recaptcha' === provider ) {
		await new Promise( ( resolve ) => api.ready( resolve ) );
		return api.execute( key, { action: 'vote' } );
	}
	return api.getResponse( poll.captchaWidget ) || '';
};

// a token is good for one vote
const resetCaptcha = ( poll ) => {
	if ( poll.captchaApi && undefined !== poll.captchaWidget ) {
		try {
			poll.captchaApi.reset( poll.captchaWidget );
		} catch ( e ) {
			// the widget is gone
		}
	}
};

/* ----- changing a vote ----- */

const changeButton = ( poll ) => {
	const foot = poll.results.querySelector( '.alpl_results_foot' );
	let button = foot?.querySelector( '.alpl_change' );
	const can = !! poll.state?.canChange;
	if ( ! button && can && foot ) {
		button = Object.assign( poll.el.ownerDocument.createElement( 'button' ), { type: 'button', className: 'alpl_link alpl_change', textContent: __( 'Change your vote', 'softicon-poll' ) } );
		button.addEventListener( 'click', () => {
			poll.showForm();
			poll.otherSync?.();
			setupCaptcha( poll );
			poll.inputs.find( ( input ) => input.checked )?.focus();
		} );
		foot.append( button );
	}
	if ( button ) {
		button.hidden = ! can;
	}
};

/* ----- the events of view.js ----- */

document.addEventListener( 'alpl:ready', ( { detail: { poll } } ) => {
	setupOther( poll );
} );

document.addEventListener( 'alpl:state', ( { detail: { poll, state } } ) => {
	poll.otherSync?.();
	// a voter who may change the vote sees the results first, with a link to change it
	if ( state.canChange && state.voted && state.results ) {
		poll.showResults( false );
	} else if ( state.canVote ) {
		setupCaptcha( poll );
	}
	if ( poll.captchaBox ) {
		poll.captchaBox.hidden = ! state.canVote;
	}
	resetCaptcha( poll );
	// the name and email fields only while voting
	const info = poll.el.querySelector( '.alpl_info' );
	if ( info ) {
		info.hidden = ! state.canVote;
		info.querySelectorAll( 'input, select, textarea' ).forEach( ( input ) => {
			input.disabled = ! state.canVote;
		} );
	}
} );

document.addEventListener( 'alpl:results', ( { detail: { poll } } ) => {
	changeButton( poll );
} );

document.addEventListener( 'alpl:beforevote', ( { detail } ) => {
	const { poll, body } = detail;
	const other = poll.config.other;
	if ( other && body.choices.includes( other.id ) ) {
		const text = ( poll.otherBox?.value || '' ).trim();
		if ( ! text ) {
			detail.cancel = __( 'Please write your answer.', 'softicon-poll' );
			poll.otherBox?.focus();
			return;
		}
		body.other = text;
	}
	// the voter's name and email (includes/class-contacts.php checks them again)
	const info = poll.el.querySelector( '.alpl_info' );
	if ( info && ! info.hidden ) {
		const field = ( name ) => info.querySelector( `[name="${ name }"]` );
		const invalid = [ ...info.querySelectorAll( 'input, select, textarea' ) ].find( ( input ) => ! input.checkValidity() );
		if ( invalid ) {
			detail.cancel = invalid.validationMessage || __( 'Please fill in the fields above the button.', 'softicon-poll' );
			invalid.focus();
			return;
		}
		// the author's own fields, by their id
		const fields = {};
		info.querySelectorAll( '[name^="alpl_field_"]' ).forEach( ( input ) => {
			const checked = input.checked ? '1' : '';
			fields[ input.name.slice( 11 ) ] = 'checkbox' === input.type ? checked : input.value.trim();
		} );
		body.info = {
			name: ( field( 'alpl_name' )?.value || '' ).trim(),
			email: ( field( 'alpl_email' )?.value || '' ).trim(),
			consent: !! field( 'alpl_consent' )?.checked,
			fields,
		};
	}
	if ( poll.config.captcha ) {
		detail.wait.push( captchaToken( poll ).then( ( token ) => {
			if ( ! token ) {
				detail.cancel = __( 'Please confirm that you are not a robot, then vote again.', 'softicon-poll' );
				return;
			}
			body.captcha = token;
		}, () => {
			detail.cancel = __( 'The anti-robot check could not be loaded. Please reload the page.', 'softicon-poll' );
		} ) );
	}
} );

/* ----- YouTube and Vimeo answers: the player loads when play is clicked (includes/class-media.php) ----- */

const PLAYERS = [ 'https://www.youtube-nocookie.com/embed/', 'https://player.vimeo.com/video/' ];

document.addEventListener( 'click', ( event ) => {
	const button = event.target.closest?.( '.alpl_poll .alpl_play' );
	const src = button?.dataset.src || '';
	if ( ! button || ! PLAYERS.some( ( start ) => src.startsWith( start ) ) ) {
		return;
	}
	// a click inside the answer's label would also pick the answer
	event.preventDefault();
	const frame = Object.assign( button.ownerDocument.createElement( 'iframe' ), {
		src,
		title: button.getAttribute( 'aria-label' ) || '',
		allow: 'autoplay; encrypted-media; picture-in-picture; fullscreen',
		allowFullscreen: true,
	} );
	button.replaceWith( frame );
	frame.focus();
} );

/* ----- share buttons after voting (config.share is the question) ----- */

const shareLinks = ( url, text ) => [
	[ 'facebook', 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent( url ) ],
	[ 'x', 'X', 'https://x.com/intent/post?url=' + encodeURIComponent( url ) + '&text=' + encodeURIComponent( text ) ],
	[ 'linkedin', 'LinkedIn', 'https://www.linkedin.com/sharing/share-offsite/?url=' + encodeURIComponent( url ) ],
	[ 'whatsapp', 'WhatsApp', 'https://wa.me/?text=' + encodeURIComponent( ( text ? text + ' ' : '' ) + url ) ],
	[ 'email', __( 'Email', 'softicon-poll' ), 'mailto:?subject=' + encodeURIComponent( text ) + '&body=' + encodeURIComponent( url ) ],
];

const shareBox = ( poll, show ) => {
	if ( undefined === poll.config.share ) {
		return;
	}
	let box = poll.el.querySelector( ':scope > .alpl_share' );
	if ( ! box && show ) {
		const doc = poll.el.ownerDocument;
		// the page without its #part, the poll may be in a template shown on many pages
		const url = window.location.href.split( '#' )[ 0 ];
		const text = poll.config.share || doc.title;
		box = Object.assign( doc.createElement( 'div' ), { className: 'alpl_share' } );
		box.append( Object.assign( doc.createElement( 'span' ), { className: 'alpl_share_title', textContent: __( 'Share this poll:', 'softicon-poll' ) } ) );
		shareLinks( url, text ).forEach( ( [ key, label, href ] ) => {
			const link = Object.assign( doc.createElement( 'a' ), { className: 'alpl_share_link alpl_share_' + key, href, textContent: label, target: '_blank', rel: 'noopener' } );
			box.append( link );
		} );
		if ( window.navigator.clipboard ) {
			const copy = Object.assign( doc.createElement( 'button' ), { type: 'button', className: 'alpl_share_link alpl_share_copy', textContent: __( 'Copy link', 'softicon-poll' ) } );
			copy.addEventListener( 'click', () => window.navigator.clipboard.writeText( url ).then( () => {
				copy.textContent = __( 'Copied', 'softicon-poll' );
				setTimeout( () => {
					copy.textContent = __( 'Copy link', 'softicon-poll' );
				}, 2000 );
			}, () => {} ) );
			box.append( copy );
		}
		( poll.el.querySelector( ':scope > .alpl_after' ) || poll.message ).after( box );
	}
	if ( box ) {
		box.hidden = ! show;
	}
};

document.addEventListener( 'alpl:state', ( { detail: { poll, state } } ) => {
	shareBox( poll, !! state.voted );
} );

/* ----- rating and Like / Dislike polls (includes/class-types.php) ----- */

// the stars up to the one pointed at, or else up to the chosen one, light up
const lightStars = ( poll, upTo ) => {
	const chosen = poll.inputs.findIndex( ( input ) => input.checked );
	const last = undefined === upTo ? chosen : upTo;
	poll.inputs.forEach( ( input, index ) => input.closest( '.alpl_option' ).classList.toggle( 'is-lit', index <= last ) );
};

// one click votes when there is nothing else to fill in: no details, no CAPTCHA, nothing an add-on asks for
const oneClick = ( poll ) => 'choice' !== ( poll.config.type || 'choice' ) && ! poll.config.captcha && ! poll.config.noOneClick && ! poll.el.querySelector( '.alpl_info' );

const setupTyped = ( poll ) => {
	const type = poll.config.type || 'choice';
	if ( 'choice' === type ) {
		return;
	}
	if ( oneClick( poll ) ) {
		poll.el.classList.add( 'alpl_one_click' );
		// a click or tap votes; the arrow keys only move between answers, so keyboard users get the Vote button
		let pointed = 0;
		poll.form.addEventListener( 'pointerdown', () => {
			pointed = Date.now();
		} );
		poll.form.addEventListener( 'keydown', () => poll.el.classList.add( 'alpl_keyboard' ) );
		poll.inputs.forEach( ( input ) => input.addEventListener( 'change', () => {
			if ( input.checked && poll.state?.canVote && Date.now() - pointed < 1500 ) {
				poll.vote();
			}
		} ) );
	}
	if ( 'rating' !== type || poll.el.classList.contains( 'alpl_faces' ) ) {
		return;
	}
	poll.inputs.forEach( ( input, index ) => {
		const option = input.closest( '.alpl_option' );
		option.addEventListener( 'mouseenter', () => ! input.disabled && lightStars( poll, index ) );
		option.addEventListener( 'mouseleave', () => lightStars( poll ) );
		input.addEventListener( 'change', () => lightStars( poll ) );
	} );
};

// "4.2 out of 5" above a rating's results, from the votes per star
const average = ( poll ) => {
	const scale = poll.config.scale || 0;
	const counts = poll.state?.results?.counts || {};
	if ( 'rating' !== poll.config.type || ! scale ) {
		return;
	}
	let sum = 0;
	let votes = 0;
	for ( let i = 1; i <= scale; i++ ) {
		sum += i * ( counts[ 'r' + i ] || 0 );
		votes += counts[ 'r' + i ] || 0;
	}
	let line = poll.results.querySelector( '.alpl_average' );
	if ( ! line ) {
		line = Object.assign( poll.el.ownerDocument.createElement( 'p' ), { className: 'alpl_average' } );
		poll.results.prepend( line );
	}
	const lang = document.documentElement.lang || undefined;
	line.textContent = votes ? sprintf(
		/* translators: 1: the average rating, like 4.2, 2: the highest rating, like 5 */
		__( '%1$s out of %2$s', 'softicon-poll' ),
		( Math.round( ( sum / votes ) * 10 ) / 10 ).toLocaleString( lang ),
		scale.toLocaleString( lang )
	) : __( 'No ratings yet.', 'softicon-poll' );
};

document.addEventListener( 'alpl:ready', ( { detail: { poll } } ) => setupTyped( poll ) );
document.addEventListener( 'alpl:state', ( { detail: { poll } } ) => {
	if ( 'rating' === poll.config.type ) {
		lightStars( poll );
	}
} );
document.addEventListener( 'alpl:results', ( { detail: { poll } } ) => average( poll ) );

// Voting extras on the page, on top of view.js through its events (alpl:ready, alpl:state, alpl:results,
// alpl:beforevote): the "Other" answer's box, the CAPTCHA, changing a vote and the voter's name and email.
// includes/class-other.php, class-captcha.php, class-rules.php and class-contacts.php put their settings in the poll's
// config and state.
import { __ } from '@wordpress/i18n';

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
		info.querySelectorAll( 'input' ).forEach( ( input ) => {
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
		const invalid = [ ...info.querySelectorAll( 'input' ) ].find( ( input ) => ! input.checkValidity() );
		if ( invalid ) {
			detail.cancel = invalid.validationMessage || __( 'Please fill in the fields above the button.', 'softicon-poll' );
			invalid.focus();
			return;
		}
		body.info = {
			name: ( field( 'alpl_name' )?.value || '' ).trim(),
			email: ( field( 'alpl_email' )?.value || '' ).trim(),
			consent: !! field( 'alpl_consent' )?.checked,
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

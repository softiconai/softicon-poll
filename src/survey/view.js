import { __, sprintf } from '@wordpress/i18n';

// The Poll Survey block: the Poll blocks inside are answered one by one (Next, Back) or all on one form, and one
// button sends them, each with its own vote (el.alpl.vote() of src/view.js), so every poll keeps its own rules,
// CAPTCHA and results. Questions the visitor can't vote in any more (answered before, closed) are left out, and so
// are questions shown only after some answers to an earlier one (config.showIf, set by SoftIcon Poll Pro) until then.
class Survey {
	constructor( el ) {
		this.el = el;
		this.config = JSON.parse( el.dataset.alplSurvey || '{}' );
		this.polls = [ ...el.querySelectorAll( '.alpl_poll[data-alpl]' ) ];
		this.steps = [];
		this.step = 0;
	}

	init() {
		if ( ! this.polls.length ) {
			return;
		}
		// each poll loads its state on its own; the survey starts once all have
		this.el.addEventListener( 'alpl:state', () => this.ready() );
		// Enter in a question goes on to the next one, not to that question's own vote
		this.el.addEventListener( 'submit', ( event ) => {
			if ( ! this.running() ) {
				return;
			}
			event.preventDefault();
			event.stopPropagation();
			this.next();
		}, true );
		this.el.addEventListener( 'change', () => this.update() );
		this.el.addEventListener( 'input', () => this.update() );
		this.ready();
	}

	running() {
		return this.started && ! this.done;
	}

	// the answers chosen in a question of this survey: ticked now, or sent before
	chosen( id ) {
		const el = this.polls.find( ( poll ) => poll.alpl.config.id === id );
		if ( ! el ) {
			return [];
		}
		const ticked = ( el.alpl.inputs || [] ).filter( ( input ) => input.checked ).map( ( input ) => input.value );
		return ticked.length ? ticked : el.alpl.state?.choices || [];
	}

	// a question with config.showIf is asked only after one of its answers to the earlier question
	visible( el ) {
		const rule = el.alpl.config.showIf;
		if ( ! rule?.poll || ! rule.answers?.length ) {
			return true;
		}
		const chosen = this.chosen( rule.poll );
		return rule.answers.some( ( id ) => chosen.includes( id ) );
	}

	// the questions to answer now
	active() {
		return this.all.filter( ( el ) => this.visible( el ) );
	}

	ready() {
		if ( this.started ) {
			this.update();
			return;
		}
		if ( ! this.polls.every( ( el ) => el.alpl?.state ) ) {
			return;
		}
		this.started = true;
		this.all = this.polls.filter( ( el ) => el.alpl.state.canVote && ! el.alpl.state.voted );
		this.steps = this.active();
		if ( ! this.all.length ) {
			this.done = true;
			return;
		}
		// only the last question may send the visitor on to the author's page
		this.all.slice( 0, -1 ).forEach( ( el ) => {
			const { config } = el.alpl;
			if ( config.after?.redirect ) {
				config.after = { ...config.after, redirect: false };
			}
		} );
		this.el.classList.add( 'is-survey' );
		this.el.classList.toggle( 'is-one-by-one', !! this.config.oneByOne );
		this.build();
		// a question's own Vote button turns on when it has an answer, also for the add-ons' kinds of question
		const watch = new MutationObserver( () => this.update() );
		this.all.forEach( ( el ) => el.alpl.voteButton && watch.observe( el.alpl.voteButton, { attributes: true, attributeFilter: [ 'disabled' ] } ) );
		this.show( 0 );
	}

	build() {
		const doc = this.el.ownerDocument;
		const make = ( tag, className, text = '' ) => Object.assign( doc.createElement( tag ), { className, textContent: text } );
		const button = ( className, text, onClick ) => {
			const el = make( 'button', 'wp-element-button ' + className, text );
			el.type = 'button';
			el.addEventListener( 'click', onClick );
			return el;
		};
		this.nav = make( 'div', 'alpl_survey_nav' );
		// the first question's color, for the bar and the buttons
		const first = this.all[ 0 ];
		this.nav.style.setProperty( '--alpl-survey-accent', getComputedStyle( first ).getPropertyValue( '--alpl-accent-color' ).trim() || '#059669' );
		this.nav.classList.toggle( 'alpl_has_accent', first.classList.contains( 'alpl_has_accent' ) );

		if ( this.config.oneByOne && this.config.progress && this.all.length > 1 ) {
			this.count = make( 'span', 'alpl_survey_count' );
			this.bar = make( 'span', 'alpl_survey_bar' );
			this.bar.append( make( 'span', 'alpl_survey_fill' ) );
			const progress = make( 'div', 'alpl_survey_progress' );
			progress.append( this.count, this.bar );
			this.nav.append( progress );
		}
		this.back = button( 'alpl_survey_back', __( 'Back', 'softicon-poll' ), () => this.show( this.step - 1, true ) );
		this.forward = button( 'alpl_survey_next', __( 'Next', 'softicon-poll' ), () => this.next() );
		this.sendButton = button( 'alpl_survey_send', this.config.submit || __( 'Send answers', 'softicon-poll' ), () => this.send() );
		const buttons = make( 'div', 'alpl_survey_buttons' );
		buttons.append( this.back, this.forward, this.sendButton );
		this.message = make( 'p', 'alpl_survey_message' );
		this.message.setAttribute( 'role', 'status' );
		this.nav.append( buttons, this.message );
		this.el.append( this.nav );
	}

	answered( el ) {
		return !! el.alpl.voteButton && ! el.alpl.voteButton.disabled;
	}

	// question i of the ones to answer; moved says the visitor moved, so the focus follows
	show( index, moved = false ) {
		this.steps = this.active();
		this.step = Math.max( 0, Math.min( index, this.steps.length - 1 ) );
		const current = this.steps[ this.step ];
		const last = this.step === this.steps.length - 1;
		if ( this.config.oneByOne ) {
			this.polls.forEach( ( el ) => {
				el.hidden = el !== current;
			} );
			this.back.hidden = 0 === this.step;
			this.forward.hidden = last;
			this.sendButton.hidden = ! last;
		} else {
			// the ones answered before stay in view, with their results; the ones not asked now are hidden
			this.all.forEach( ( el ) => {
				el.hidden = ! this.steps.includes( el );
			} );
			this.back.hidden = true;
			this.forward.hidden = true;
		}
		if ( this.count ) {
			this.count.textContent = sprintf(
				/* translators: 1: the number of the question shown, 2: how many questions there are */
				__( 'Question %1$d of %2$d', 'softicon-poll' ),
				this.step + 1,
				this.steps.length
			);
			this.bar.firstChild.style.width = ( ( this.step + 1 ) / this.steps.length * 100 ) + '%';
		}
		this.message.textContent = '';
		this.update();
		if ( moved && this.config.oneByOne ) {
			current.scrollIntoView( { block: 'nearest' } );
			current.querySelector( '.alpl_input:not(:disabled), input, select, textarea' )?.focus( { preventScroll: true } );
		}
	}

	update() {
		if ( ! this.running() || ! this.nav ) {
			return;
		}
		// an answer may bring a question in or leave it out
		const steps = this.active();
		if ( steps.length !== this.steps.length || steps.some( ( el, i ) => el !== this.steps[ i ] ) ) {
			const current = this.steps[ this.step ];
			this.steps = steps;
			this.show( Math.max( 0, steps.indexOf( current ) ) );
			return;
		}
		this.forward.disabled = this.sending || ! this.answered( this.steps[ this.step ] );
		this.back.disabled = !! this.sending;
		this.sendButton.disabled = this.sending || ! this.steps.every( ( el ) => el.alpl.state?.voted || this.answered( el ) );
	}

	next() {
		if ( this.config.oneByOne && this.step < this.steps.length - 1 ) {
			if ( this.answered( this.steps[ this.step ] ) ) {
				this.show( this.step + 1, true );
			}
			return;
		}
		this.send();
	}

	async send() {
		if ( this.sending || this.sendButton.disabled ) {
			return;
		}
		this.sending = true;
		this.update();
		this.el.classList.add( 'alpl_busy' );
		try {
			for ( const [ index, el ] of this.steps.entries() ) {
				// sent on an earlier try
				if ( el.alpl.state.voted ) {
					continue;
				}
				await el.alpl.vote();
				if ( ! el.alpl.state?.voted ) {
					// refused, such as a CAPTCHA to solve: that question says why
					this.sending = false;
					this.show( index, true );
					this.message.textContent = __( 'Please check this question, then send again.', 'softicon-poll' );
					return;
				}
			}
			this.finish();
		} finally {
			this.sending = false;
			this.el.classList.remove( 'alpl_busy' );
			this.update();
		}
	}

	// every question back in view, each with its own thank-you or results
	finish() {
		this.done = true;
		this.el.classList.remove( 'is-survey', 'is-one-by-one' );
		// a question that was not asked stays hidden
		this.polls.forEach( ( el ) => {
			el.hidden = this.all.includes( el ) && ! this.steps.includes( el );
		} );
		this.nav.querySelector( '.alpl_survey_progress' )?.remove();
		this.nav.querySelector( '.alpl_survey_buttons' )?.remove();
		this.message.textContent = this.config.thanks || __( 'Thanks! Your answers were saved.', 'softicon-poll' );
		this.el.scrollIntoView( { block: 'nearest' } );
	}
}

const run = () => document.querySelectorAll( '.alpl_survey[data-alpl-survey]' ).forEach( ( el ) => {
	if ( ! el.alplSurvey ) {
		el.alplSurvey = new Survey( el );
		el.alplSurvey.init();
	}
} );

if ( 'loading' === document.readyState ) {
	document.addEventListener( 'DOMContentLoaded', run );
} else {
	run();
}

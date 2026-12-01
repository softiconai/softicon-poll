import { __, _n, sprintf } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import { Button, CheckboxControl, DateTimePicker, Dropdown, ExternalLink, Modal, TextControl } from '@wordpress/components';
import { dateI18n, getDate, getSettings, isInTheFuture } from '@wordpress/date';
import { FieldHead, HelpCards, Panel, Tiles, ToggleRow } from '../../../../vendor/softicon-tools/components/Panels';
import { formats, helpCards, layouts, showResultsOptions, voteAgainOptions } from '../../../../utils/options';
import { columnCount, hasText } from '../../../../utils/functions';
import ProNotice, { editorInfo } from '../../ProNotice';
import { videos, watchText } from '../../../../utils/videos';

// a 12-hour clock when the site's time format has am/pm
const is12Hour = /a(?!\\)/i.test( getSettings().formats.time.toLowerCase().replace( /\\\\/g, '' ).split( '' ).reverse().join( '' ) );

const plain = ( html ) => ( html || '' ).replace( /<[^>]*>/g, '' ).trim();

// the video about these settings, on YouTube in a new tab
const Watch = ( { video } ) => <p className="alplHelp alplWatch"><ExternalLink href={ video.url }>{ watchText( video ) }</ExternalLink></p>;

// a date and time in the site's zone (the stored value has none), with Remove
const DateField = ( { label, tip, empty, value, onChange } ) => <div className="alplStack">
	<FieldHead label={ label } tip={ tip } />
	<div className="alplButtons">
		<Dropdown popoverProps={ { placement: 'left-start' } }
			renderToggle={ ( { isOpen, onToggle } ) => <Button variant="secondary" onClick={ onToggle } aria-expanded={ isOpen }>
				{ value ? dateI18n( getSettings().formats.datetime, getDate( value ) ) : empty }
			</Button> }
			renderContent={ () => <div className="alplDatePicker">
				<DateTimePicker currentDate={ value || undefined } onChange={ ( val ) => onChange( val || '' ) } is12Hour={ is12Hour } />
			</div> } />
		{ value && <Button variant="tertiary" isDestructive onClick={ () => onChange( '' ) }>{ __( 'Remove', 'softicon-poll' ) }</Button> }
	</div>
</div>;

// "Only these roles vote" (SoftIcon Poll Pro uses the same for "Only these roles see the results")
export const Roles = ( { label, tip, value, onChange } ) => <div>
	<FieldHead label={ label } tip={ tip } />
	<div className="alplRoles">
		{ ( editorInfo.roles || [] ).map( ( role ) => <CheckboxControl key={ role.value } label={ role.label } checked={ value.includes( role.value ) } __nextHasNoMarginBottom
			onChange={ ( on ) => onChange( on ? [ ...value, role.value ] : value.filter( ( key ) => key !== role.value ) ) } /> ) }
	</div>
</div>;

const Votes = ( { options, votes } ) => {
	const { results, busy, refresh, reset } = votes;
	const [ confirming, setConfirming ] = useState( false );

	if ( ! results ) {
		return <p className="alplHelp">{ busy ? __( 'Loading…', 'softicon-poll' ) : __( 'The votes show here once the post is saved.', 'softicon-poll' ) }</p>;
	}

	return <div className="alplStack">
		<ul className="alplVotes">
			{ options.filter( ( option ) => hasText( option.text ) || option.image?.url ).map( ( option, index ) => <li key={ option.id }>
				<span>{ plain( option.text ) || sprintf(
					/* translators: %d: the answer's position, like 1 */
					__( 'Answer %d', 'softicon-poll' ),
					index + 1
				) }</span>
				<strong>{ results.counts[ option.id ] || 0 }</strong>
			</li> ) }
		</ul>
		<p className="alplHelp">{
			/* translators: %s: number of people who voted */
			sprintf( _n( '%s person voted.', '%s people voted.', results.voters, 'softicon-poll' ), results.voters )
		}</p>
		<div className="alplButtons">
			<Button variant="secondary" size="small" onClick={ refresh } isBusy={ busy } disabled={ busy }>{ __( 'Refresh', 'softicon-poll' ) }</Button>
			<Button variant="secondary" size="small" isDestructive onClick={ () => setConfirming( true ) } disabled={ busy || ! results.voters }>{ __( 'Reset votes', 'softicon-poll' ) }</Button>
		</div>

		{ confirming && <Modal title={ __( 'Reset votes?', 'softicon-poll' ) } onRequestClose={ () => setConfirming( false ) } size="small">
			<p>{ __( 'Every vote of this poll is deleted and everyone can vote again. This cannot be undone.', 'softicon-poll' ) }</p>
			<div className="alplButtons alplModalButtons">
				<Button variant="tertiary" onClick={ () => setConfirming( false ) }>{ __( 'Cancel', 'softicon-poll' ) }</Button>
				<Button variant="primary" isDestructive onClick={ () => {
					setConfirming( false );
					reset();
				} }>{ __( 'Reset votes', 'softicon-poll' ) }</Button>
			</div>
		</Modal> }
	</div>;
};

// a message for each answer, and where voters go next (render.php checks the link, view.js shows it)
const AfterVoting = ( { options, thanksText, answerMessages, afterUrl, afterText, afterRedirect, setAttributes } ) => {
	const messages = answerMessages && 'object' === typeof answerMessages && ! Array.isArray( answerMessages ) ? answerMessages : {};
	const [ each, setEach ] = useState( Object.values( messages ).some( ( text ) => ( text || '' ).trim() ) );
	const answers = options.filter( ( option ) => hasText( option.text ) || option.image?.url );
	const badLink = afterUrl.trim() && ! /^(https?:\/\/|\/)/i.test( afterUrl.trim() );

	return <>
		<ToggleRow label={ __( 'A message for each answer', 'softicon-poll' ) } tip={ __( 'Voters see the message of the answer they picked instead of the thank-you message, such as a tip, a fact or a next step. Leave one empty for the thank-you message.', 'softicon-poll' ) } checked={ each }
			onChange={ ( on ) => {
				setEach( on );
				if ( ! on ) {
					setAttributes( { answerMessages: {} } );
				}
			} } />
		{ each && answers.map( ( option, index ) => <div key={ option.id }>
			<FieldHead label={ plain( option.text ) || sprintf(
				/* translators: %d: the answer's position, like 1 */
				__( 'Answer %d', 'softicon-poll' ),
				index + 1
			) } />
			<TextControl label={ plain( option.text ) || __( 'Answer', 'softicon-poll' ) } hideLabelFromVision value={ messages[ option.id ] || '' } placeholder={ thanksText || __( 'Thanks for voting!', 'softicon-poll' ) } __next40pxDefaultSize __nextHasNoMarginBottom
				onChange={ ( val ) => setAttributes( { answerMessages: { ...messages, [ option.id ]: val } } ) } />
		</div> ) }

		<div>
			<FieldHead label={ __( 'Link after voting', 'softicon-poll' ) } tip={ __( 'A button under the poll for people who voted, such as your newsletter, a product or the full report. Leave empty for none.', 'softicon-poll' ) } />
			<TextControl type="url" label={ __( 'Link after voting', 'softicon-poll' ) } hideLabelFromVision value={ afterUrl } placeholder="https://" __next40pxDefaultSize __nextHasNoMarginBottom
				onChange={ ( val ) => setAttributes( { afterUrl: val } ) } />
			{ badLink && <p className="alplHelp alplWarn">{ __( 'Start the link with https:// or with / for a page of this site.', 'softicon-poll' ) }</p> }
		</div>
		{ afterUrl.trim() && <>
			<div>
				<FieldHead label={ __( 'Button text', 'softicon-poll' ) } tip={ __( 'Leave empty for "Continue" in the visitor\'s language.', 'softicon-poll' ) } />
				<TextControl label={ __( 'Button text', 'softicon-poll' ) } hideLabelFromVision value={ afterText } placeholder={ __( 'Continue', 'softicon-poll' ) } __next40pxDefaultSize __nextHasNoMarginBottom
					onChange={ ( val ) => setAttributes( { afterText: val } ) } />
			</div>
			<ToggleRow label={ __( 'Go there right after voting', 'softicon-poll' ) } tip={ __( 'Voters are taken to the link a moment after the thank-you, instead of clicking the button. Only for pages of this site; a link to another site stays a button. People who come back still see the button.', 'softicon-poll' ) } checked={ afterRedirect } onChange={ ( val ) => setAttributes( { afterRedirect: val } ) } />
		</> }
	</>;
};

const General = ( { attributes, setAttributes, votes } ) => {
	const { options, multiple, maxChoices, shuffle, columns, otherAnswer, otherLabel, showResults, resultsFormat, showTotal, sortResults, closed, startDate, endDate, countdown, loginOnly, voteAgain, changeVote, voteRoles, captcha, voteText, thanksText, answerMessages, afterUrl, afterText, afterRedirect, askName, askEmail, infoRequired, consentText, mailchimp, emailVotes } = attributes;
	const set = ( key ) => ( val ) => setAttributes( { [ key ]: val } );
	// the stored date has no zone, it is the site's time
	const ended = endDate && ! isInTheFuture( endDate );
	const later = startDate && isInTheFuture( startDate );

	return <>
		<Panel id="help" title={ __( 'Help', 'softicon-poll' ) }>
			<HelpCards cards={ helpCards } />
			<p className="alplHelp">{ __( 'Email:', 'softicon-poll' ) } <a href="mailto:support@softiconai.com">support@softiconai.com</a></p>
		</Panel>

		<Panel id="answers" title={ __( 'Answers', 'softicon-poll' ) }>
			<ToggleRow label={ __( 'Allow more than one answer', 'softicon-poll' ) } tip={ __( 'Visitors tick boxes instead of picking one answer.', 'softicon-poll' ) } checked={ multiple } onChange={ set( 'multiple' ) } />

			{ multiple && <div>
				<FieldHead label={ __( 'Most answers per visitor', 'softicon-poll' ) } tip={ __( '0 means any number of answers.', 'softicon-poll' ) } />
				<TextControl type="number" min={ 0 } max={ options.length } label={ __( 'Most answers per visitor', 'softicon-poll' ) } hideLabelFromVision value={ maxChoices }
					onChange={ ( val ) => setAttributes( { maxChoices: Math.max( 0, parseInt( val, 10 ) || 0 ) } ) } __next40pxDefaultSize __nextHasNoMarginBottom />
			</div> }

			<ToggleRow label={ __( 'Shuffle the answers', 'softicon-poll' ) } tip={ __( 'Each visitor sees the answers in a new order, so the first one gets no extra votes. The editor and the results keep your order.', 'softicon-poll' ) } checked={ shuffle } onChange={ set( 'shuffle' ) } />

			<ToggleRow label={ __( '"Other" with a text box', 'softicon-poll' ) } tip={ __( 'A last answer where visitors write their own. It is counted like the others; what they write is listed under Poll → Dashboard → Polls and in the votes CSV.', 'softicon-poll' ) } checked={ otherAnswer } onChange={ set( 'otherAnswer' ) } />
			{ otherAnswer && <div>
				<FieldHead label={ __( 'Answer text', 'softicon-poll' ) } tip={ __( 'Leave empty for "Other" in the visitor\'s language.', 'softicon-poll' ) } />
				<TextControl label={ __( 'Answer text', 'softicon-poll' ) } hideLabelFromVision value={ otherLabel } placeholder={ __( 'Other', 'softicon-poll' ) } onChange={ set( 'otherLabel' ) } __next40pxDefaultSize __nextHasNoMarginBottom />
				<p className="alplHelp">{ __( 'It shows on the page as the last answer, after the ones you wrote.', 'softicon-poll' ) }</p>
			</div> }

			<Tiles label={ __( 'Layout', 'softicon-poll' ) } tip={ __( 'Columns show the answers as cards, best with an image on each answer. Phones show two columns at most.', 'softicon-poll' ) } value={ columnCount( columns ) } options={ layouts } onChange={ set( 'columns' ) } />

			<p className="alplHelp">{ __( 'Write the answers in the block. Press Enter for the next one.', 'softicon-poll' ) }</p>
		</Panel>

		<Panel id="results" title={ __( 'Results', 'softicon-poll' ) }>
			<Tiles label={ __( 'Show results', 'softicon-poll' ) } tip={ __( 'When visitors see the votes. Always adds a "View results" link before voting. With Never, visitors never see them; people who can edit this post see them here and on the page.', 'softicon-poll' ) } value={ showResults } options={ showResultsOptions } onChange={ set( 'showResults' ) } />

			<Tiles label={ __( 'Show as', 'softicon-poll' ) } value={ resultsFormat } options={ formats } onChange={ set( 'resultsFormat' ) } />
			<ToggleRow label={ __( 'Total votes', 'softicon-poll' ) } tip={ __( 'The number of people who voted, under the results.', 'softicon-poll' ) } checked={ showTotal } onChange={ set( 'showTotal' ) } />
			<ToggleRow label={ __( 'Most votes first', 'softicon-poll' ) } tip={ __( 'The results are sorted by votes. Answers with the same number keep their order.', 'softicon-poll' ) } checked={ sortResults } onChange={ set( 'sortResults' ) } />
			{ ! editorInfo.pro && <ProNotice text={ __( 'Results that update by themselves while people watch, pie, donut and column charts, and results shown only after enough votes or to some roles are available in Pro.', 'softicon-poll' ) } /> }
		</Panel>

		<Panel id="texts" title={ __( 'Texts', 'softicon-poll' ) }>
			<div>
				<FieldHead label={ __( 'Vote button', 'softicon-poll' ) } tip={ __( 'Leave empty for "Vote" in the visitor\'s language.', 'softicon-poll' ) } />
				<TextControl label={ __( 'Vote button', 'softicon-poll' ) } hideLabelFromVision value={ voteText } placeholder={ __( 'Vote', 'softicon-poll' ) }
					onChange={ set( 'voteText' ) } __next40pxDefaultSize __nextHasNoMarginBottom />
			</div>
			<div>
				<FieldHead label={ __( 'Thank-you message', 'softicon-poll' ) } tip={ __( 'Shown after voting. Leave empty for "Thanks for voting!" in the visitor\'s language.', 'softicon-poll' ) } />
				<TextControl label={ __( 'Thank-you message', 'softicon-poll' ) } hideLabelFromVision value={ thanksText } placeholder={ __( 'Thanks for voting!', 'softicon-poll' ) }
					onChange={ set( 'thanksText' ) } __next40pxDefaultSize __nextHasNoMarginBottom />
			</div>
		</Panel>

		<Panel id="after" title={ __( 'After voting', 'softicon-poll' ) }>
			<p className="alplHelp">{ __( 'Voters often vote and leave. Show each answer its own message, and send them on to your next page.', 'softicon-poll' ) }</p>
			<Watch video={ videos.leads } />
			<AfterVoting { ...{ options, thanksText, answerMessages, afterUrl, afterText, afterRedirect, setAttributes } } />
			<ToggleRow label={ __( 'Email me each vote', 'softicon-poll' ) } tip={ sprintf(
				/* translators: %s: email addresses */
				__( 'A short email with the answer and the results so far, to %s. Change the address under Poll → Dashboard → Manage → Settings.', 'softicon-poll' ),
				editorInfo.emailTo || __( 'the site\'s admin email', 'softicon-poll' )
			) } checked={ emailVotes } onChange={ set( 'emailVotes' ) } />
			{ ! editorInfo.pro && <ProNotice text={ __( 'An email at 10, 100 or 1,000 votes, a weekly summary and the final results when the poll closes are available in Pro.', 'softicon-poll' ) } /> }
		</Panel>

		<Panel id="info" title={ __( 'Voter details', 'softicon-poll' ) }>
			<p className="alplHelp">{ __( 'Turn votes into leads: ask for the name and email, and add voters to Mailchimp.', 'softicon-poll' ) }</p>
			<Watch video={ videos.leads } />
			<ToggleRow label={ __( 'Ask for the name', 'softicon-poll' ) } tip={ __( 'A Name field above the Vote button.', 'softicon-poll' ) } checked={ askName } onChange={ set( 'askName' ) } />
			<ToggleRow label={ __( 'Ask for the email', 'softicon-poll' ) } tip={ __( 'An Email field above the Vote button. Good for giveaways, follow-ups and growing your list.', 'softicon-poll' ) } checked={ askEmail } onChange={ set( 'askEmail' ) } />
			{ ( askName || askEmail ) && <>
				<ToggleRow label={ __( 'Required', 'softicon-poll' ) } tip={ __( 'Off: visitors may leave the fields empty and still vote.', 'softicon-poll' ) } checked={ infoRequired } onChange={ set( 'infoRequired' ) } />
				<div>
					<FieldHead label={ __( 'Consent checkbox', 'softicon-poll' ) } tip={ __( 'A box visitors tick to agree, such as to get your newsletter. Leave empty for none. With a box, the details are kept only when it is ticked.', 'softicon-poll' ) } />
					<TextControl label={ __( 'Consent checkbox', 'softicon-poll' ) } hideLabelFromVision value={ consentText } placeholder={ __( 'I agree to get emails from this site.', 'softicon-poll' ) }
						onChange={ set( 'consentText' ) } __next40pxDefaultSize __nextHasNoMarginBottom />
				</div>
				{ askEmail && <ToggleRow label={ __( 'Add to Mailchimp', 'softicon-poll' ) } tip={ __( 'The email (and name) goes to your Mailchimp audience a moment after the vote. Set the API key and audience once under Poll → Dashboard → Manage → Settings.', 'softicon-poll' ) } checked={ mailchimp } onChange={ set( 'mailchimp' ) } /> }
				{ askEmail && mailchimp && ! editorInfo.mailchimp && <p className="alplHelp alplWarn">
					{ __( 'No Mailchimp audience is set up yet.', 'softicon-poll' ) } { editorInfo.settings && <ExternalLink href={ editorInfo.settings }>{ __( 'Set it up', 'softicon-poll' ) }</ExternalLink> }
				</p> }
				<p className="alplHelp">{ __( 'The details are listed with each vote under Poll → Dashboard → Polls → Votes, and in the votes CSV. Mention them in your privacy policy.', 'softicon-poll' ) }</p>
			</> }
			{ ! editorInfo.pro && <ProNotice text={ __( 'Sending the details to FluentCRM, Zapier or any app with a webhook is available in Pro.', 'softicon-poll' ) } /> }
		</Panel>

		<Panel id="voting" title={ __( 'Voting', 'softicon-poll' ) }>
			<ToggleRow label={ __( 'Only logged-in users', 'softicon-poll' ) } tip={ __( 'Visitors who are not logged in see a link to log in. Each account votes once.', 'softicon-poll' ) } checked={ loginOnly } onChange={ set( 'loginOnly' ) } />

			{ ! loginOnly && <p className="alplHelp">{ __( 'Each visitor votes once, checked by browser and by a scrambled form of the IP address. The address itself is never saved.', 'softicon-poll' ) }</p> }

			<Tiles label={ __( 'Each visitor votes', 'softicon-poll' ) } tip={ __( 'Daily lets the same person vote again every day, as in a contest. The day, hour and week follow the site\'s time zone.', 'softicon-poll' ) } value={ voteAgain || 'never' } options={ voteAgainOptions } onChange={ set( 'voteAgain' ) } />
			<ToggleRow label={ __( 'Allow changing the vote', 'softicon-poll' ) } tip={ __( 'Voters see a "Change your vote" link under the results while the poll is open. Only when the vote is surely theirs: by account, or by the same browser.', 'softicon-poll' ) } checked={ changeVote } onChange={ set( 'changeVote' ) } />
			<Roles label={ __( 'Only these roles vote', 'softicon-poll' ) } tip={ __( 'None ticked: everyone can vote. Ticked: visitors log in, and only accounts with one of these roles vote.', 'softicon-poll' ) } value={ voteRoles || [] } onChange={ set( 'voteRoles' ) } />
			{ !! voteRoles?.length && ! loginOnly && <p className="alplHelp">{ __( 'With roles ticked, visitors must log in to vote.', 'softicon-poll' ) }</p> }
			<ToggleRow label={ __( 'CAPTCHA', 'softicon-poll' ) } tip={ __( 'Visitors prove they are not a robot before the vote counts. Set the service and its keys once under Poll → Dashboard → Manage → Settings.', 'softicon-poll' ) } checked={ captcha } onChange={ set( 'captcha' ) } />
			{ captcha && ! editorInfo.captcha && <p className="alplHelp alplWarn">
				{ __( 'No CAPTCHA service is set up yet, so votes are not checked.', 'softicon-poll' ) } { editorInfo.settings && <ExternalLink href={ editorInfo.settings }>{ __( 'Set it up', 'softicon-poll' ) }</ExternalLink> }
			</p> }

			<ToggleRow label={ __( 'Poll closed', 'softicon-poll' ) } tip={ __( 'No more votes. Visitors see the results unless they are set to Never.', 'softicon-poll' ) } checked={ closed } onChange={ set( 'closed' ) } />

			<Watch video={ videos.autopilot } />
			<DateField label={ __( 'Start date', 'softicon-poll' ) } tip={ __( "The poll opens by itself at this time, in your site's time zone. Until then visitors see the question and when voting opens.", 'softicon-poll' ) }
				empty={ __( 'Open now', 'softicon-poll' ) } value={ startDate } onChange={ set( 'startDate' ) } />
			<DateField label={ __( 'End date', 'softicon-poll' ) } tip={ __( "The poll closes by itself at this time, in your site's time zone.", 'softicon-poll' ) }
				empty={ __( 'Set an end date', 'softicon-poll' ) } value={ endDate } onChange={ set( 'endDate' ) } />
			{ startDate && endDate && getDate( startDate ) >= getDate( endDate ) && <p className="alplHelp alplWarn">{ __( 'The start date is after the end date, so the poll never opens.', 'softicon-poll' ) }</p> }
			{ ( later || ( endDate && ! ended ) ) && <ToggleRow label={ __( 'Countdown', 'softicon-poll' ) } tip={ __( 'Shows the time left, like "Voting opens in 2 days" or "Voting ends in 3 hours", instead of the date.', 'softicon-poll' ) } checked={ countdown } onChange={ set( 'countdown' ) } /> }
			{ ended && <p className="alplHelp alplWarn">{ __( 'The end date has passed, the poll is closed.', 'softicon-poll' ) }</p> }
			{ ! editorInfo.pro && <ProNotice text={ __( 'A vote limit that closes the poll by itself after a number of votes is available in Pro.', 'softicon-poll' ) } /> }
		</Panel>

		<Panel id="votes" title={ __( 'Votes', 'softicon-poll' ) }>
			<Votes options={ options } votes={ votes } />
			<p className="alplHelp">{ __( 'Every single vote, to delete a fake one or add votes counted on paper, is under Poll → Dashboard → Polls → Votes.', 'softicon-poll' ) }</p>
			<Watch video={ videos.clean } />
		</Panel>

		{ /* the Pro settings of this block, shown as notices only: the code is in Pro, which replaces these panels */ }
		{ ! editorInfo.pro && <>
			<Panel id="pro-live" title={ __( 'Live results & sharing', 'softicon-poll' ) } badge={ __( 'Pro', 'softicon-poll' ) }>
				<ProNotice text={ __( 'Results that update by themselves, a share link, a QR code and a full-screen presentation for events and classes are available in Pro.', 'softicon-poll' ) } />
			</Panel>
			<Panel id="pro-results-rules" title={ __( 'Who sees the results', 'softicon-poll' ) } badge={ __( 'Pro', 'softicon-poll' ) }>
				<ProNotice text={ __( 'Showing the results only after a number of votes, or only to the user roles you choose, is available in Pro.', 'softicon-poll' ) } />
			</Panel>
		</> }
	</>;
};

export default General;

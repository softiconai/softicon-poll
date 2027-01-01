import { __, _n, sprintf } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import { applyFilters } from '@wordpress/hooks';
import { Button, CheckboxControl, DateTimePicker, Dropdown, ExternalLink, Modal, TextControl } from '@wordpress/components';
import { dateI18n, getDate, getSettings, isInTheFuture } from '@wordpress/date';
import { FieldHead, HelpCards, Panel, Tiles, ToggleRow } from '../../../../vendor/softicon-tools/components/Panels';
import { formats, helpCards, layouts, showResultsOptions, resultsOrders, startOverOptions, voteAgainOptions, voteCheckOptions } from '../../../../utils/options';
import { columnCount, isFilled } from '../../../../utils/functions';
import { pollTypes, ratingIcons, typedOptions } from '../../../../utils/types';
import ProNotice, { editorInfo } from '../../ProNotice';
import InfoFields from './InfoFields';
import EmbedCode from './EmbedCode';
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
			{ options.filter( isFilled ).map( ( option, index ) => <li key={ option.id }>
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
	const answers = options.filter( isFilled );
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
	const { pollType, ratingIcon, ratingScale, options, multiple, maxChoices, shuffle, columns, otherAnswer, otherLabel, showResults, resultsDate, startOver, shareButtons, resultsFormat, showTotal, sortResults, resultsOrder, closed, startDate, endDate, countdown, loginOnly, voteAgain, voteCheck, changeVote, voteRoles, captcha, voteText, thanksText, answerMessages, afterUrl, afterText, afterRedirect, askName, askEmail, infoFields, infoRequired, consentText, mailchimp, emailVotes } = attributes;
	// how visitors who are not logged in are told apart, and what each choice means
	const checkTip = 'browser' === voteCheck
		? __( 'Everyone on a shared Wi-Fi, such as a class, an office or an event, can vote. Someone who clears the cookies or uses another browser can vote again, so for a contest add CAPTCHA or Only logged-in users.', 'softicon-poll' )
		: __( 'One vote per internet connection, checked by a scrambled form of the IP address (never saved) and the browser. People on the same Wi-Fi share one vote: for a class, an office or an event, choose By browser.', 'softicon-poll' );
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
			{ /* a password or a written-answer poll from SoftIcon Poll Pro: without Pro the poll stays closed */ }
			{ ! window.alplPro && ( attributes.pollPassword || 'text' === pollType || 'range' === pollType ) && <p className="alplHelp alplWarn">{ __( 'This poll was set up with SoftIcon Poll Pro (a password, written answers or a slider). While Pro is not active, the page shows it closed or not at all.', 'softicon-poll' ) }</p> }
			<div className="alplPollTypes">
				<Tiles label={ __( 'Poll type', 'softicon-poll' ) } tip={ __( 'Answers: you write them. Rating: stars or faces, with the average in the results. Like / Dislike: two thumbs. A rating and Like / Dislike vote with one click. Your written answers are kept if you switch back.', 'softicon-poll' ) } value={ pollType || 'choice' } options={ applyFilters( 'alpl.block.pollTypes', pollTypes ) } onChange={ set( 'pollType' ) } />
			</div>
			{ /* SoftIcon Poll Pro adds the settings of its own poll types here, such as the slider's numbers */ }
			{ applyFilters( 'alpl.block.typeSettings', null, { attributes, setAttributes } ) }
			{ 'rating' === pollType && <>
				<Tiles label={ __( 'Rate with', 'softicon-poll' ) } value={ ratingIcon || 'stars' } options={ applyFilters( 'alpl.block.ratingIcons', ratingIcons ) } onChange={ set( 'ratingIcon' ) } />
				{ 'emoji' !== ratingIcon && <div>
					<FieldHead label={ __( 'Number of stars', 'softicon-poll' ) } tip={ __( 'From 3 to 10.', 'softicon-poll' ) } />
					<TextControl type="number" min={ 3 } max={ 10 } label={ __( 'Number of stars', 'softicon-poll' ) } hideLabelFromVision value={ ratingScale }
						onChange={ ( val ) => setAttributes( { ratingScale: Math.max( 3, Math.min( 10, parseInt( val, 10 ) || 5 ) ) } ) } __next40pxDefaultSize __nextHasNoMarginBottom />
				</div> }
			</> }
			{ ! typedOptions( attributes ) && <>
				<ToggleRow label={ __( 'Multiple answers', 'softicon-poll' ) } tip={ __( 'Visitors tick boxes instead of picking one answer.', 'softicon-poll' ) } checked={ multiple } onChange={ set( 'multiple' ) } />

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
			</> }
		</Panel>

		<Panel id="results" title={ __( 'Results', 'softicon-poll' ) }>
			<Tiles label={ __( 'Show results', 'softicon-poll' ) } tip={ __( 'When visitors see the votes. Always adds a "View results" link before voting. With Never, visitors never see them; people who can edit this post see them here and on the page. On a date keeps them hidden until the day you announce them.', 'softicon-poll' ) } value={ showResults } options={ showResultsOptions } onChange={ set( 'showResults' ) } />
			{ 'date' === showResults && <>
				<DateField label={ __( 'Results date', 'softicon-poll' ) } tip={ __( "From this time on, everyone sees the results, in your site's time zone. If the poll closes first, they show then.", 'softicon-poll' ) }
					empty={ __( 'Pick a date', 'softicon-poll' ) } value={ resultsDate } onChange={ set( 'resultsDate' ) } />
				{ ! resultsDate && <p className="alplHelp alplWarn">{ __( 'Pick a date, or the results show only when the poll closes.', 'softicon-poll' ) }</p> }
			</> }

			<Tiles label={ __( 'Show as', 'softicon-poll' ) } value={ resultsFormat } options={ formats } onChange={ set( 'resultsFormat' ) } />
			<ToggleRow label={ __( 'Total votes', 'softicon-poll' ) } tip={ __( 'The number of people who voted, under the results.', 'softicon-poll' ) } checked={ showTotal } onChange={ set( 'showTotal' ) } />
			<Tiles label={ __( 'Results order', 'softicon-poll' ) } tip={ __( 'The order of the answers in the results. A–Z helps with a long list, such as countries or products. Answers with the same number of votes keep their order.', 'softicon-poll' ) }
				value={ resultsOrder || ( sortResults ? 'votes' : 'written' ) } options={ resultsOrders.filter( ( order ) => 'az' !== order.value || 'choice' === ( pollType || 'choice' ) ) }
				onChange={ ( value ) => setAttributes( { resultsOrder: 'written' === value ? '' : value, sortResults: 'votes' === value } ) } />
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
			<AfterVoting { ...{ options: typedOptions( attributes ) || options, thanksText, answerMessages, afterUrl, afterText, afterRedirect, setAttributes } } />
			<ToggleRow label={ __( 'Share buttons', 'softicon-poll' ) } tip={ __( 'After voting, people see buttons to share the poll on Facebook, X, LinkedIn, WhatsApp and by email, and to copy its link. More visitors, more votes.', 'softicon-poll' ) } checked={ shareButtons } onChange={ set( 'shareButtons' ) } />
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
			<InfoFields fields={ infoFields } onChange={ set( 'infoFields' ) } />
			{ ( askName || askEmail ) && <ToggleRow label={ __( 'Name and email required', 'softicon-poll' ) } tip={ __( 'Off: visitors may leave the name and email empty and still vote. Your own fields have their own Required box.', 'softicon-poll' ) } checked={ infoRequired } onChange={ set( 'infoRequired' ) } /> }
			{ ( askName || askEmail || !! infoFields?.length ) && <>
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

			{ ! loginOnly && <Tiles label={ __( 'Visitors are told apart', 'softicon-poll' ) } tip={ checkTip }
				value={ voteCheck || 'network' } options={ voteCheckOptions } onChange={ set( 'voteCheck' ) } /> }

			<Tiles label={ __( 'Each visitor votes', 'softicon-poll' ) } tip={ __( 'Daily lets the same person vote again every day, as in a contest. The day, hour and week follow the site\'s time zone.', 'softicon-poll' ) } value={ voteAgain || 'never' } options={ voteAgainOptions } onChange={ set( 'voteAgain' ) } />
			<Tiles label={ __( 'Start over', 'softicon-poll' ) } tip={ __( 'A fresh poll every day, week (from Monday) or month, such as "Question of the week": the results count from the start of the period and everyone votes again. Earlier votes are kept in the vote log and the votes CSV.', 'softicon-poll' ) } value={ startOver || 'never' } options={ startOverOptions } onChange={ set( 'startOver' ) } />
			{ startOver && 'never' !== startOver && <Watch video={ videos.weekly } /> }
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

		<Panel id="embed" title={ __( 'Embed on another site', 'softicon-poll' ) }>
			<p className="alplHelp">{ __( 'Paste this code on another website, such as a partner\'s site or a landing page, to show the poll there. The votes come to this site. It works once this page is published.', 'softicon-poll' ) }</p>
			<EmbedCode code={ ( editorInfo.embed || '' ).split( 'ALPLID' ).join( attributes.pollId || '' ) } />
		</Panel>

		<Panel id="votes" title={ __( 'Votes', 'softicon-poll' ) }>
			<Votes options={ typedOptions( attributes ) || options } votes={ votes } />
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

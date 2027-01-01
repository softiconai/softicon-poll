// the Polls tab: every poll on the site, the post it lives in, open or closed, how many people voted and its shortcode
// (includes/class-dashboard.php polls())
import { useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import { applyFilters } from '@wordpress/hooks';
import { duplicateUrl, exportUrl, useApi } from './api';
import Status from './Status';
import { Code } from './Copy';
import Written from './Written';
import VoteLog from './VoteLog';

const Empty = ( { config } ) => <div className="alpl-card alpl-polls-empty">
	<span className="dashicons dashicons-chart-bar" aria-hidden="true" />
	<h3>{ __( 'No polls yet', 'softicon-poll' ) }</h3>
	<p>{ __( 'Add the Poll block to any page or post, or make a poll under Poll → All Polls and use its shortcode. Every poll shows up here once it is saved.', 'softicon-poll' ) }</p>
	<p className="alpl-actions">
		<a className="alpl-btn alpl-btn-coral" href={ config.urls.newPoll }>{ __( 'Add a poll', 'softicon-poll' ) }</a>
		<a className="alpl-btn alpl-btn-line" href={ config.urls.newPage }>{ __( 'Create a page', 'softicon-poll' ) }</a>
	</p>
</div>;

const State = ( { poll } ) => {
	if ( ! poll.found ) {
		return <span className="alpl-state is-missing">{ __( 'Not found', 'softicon-poll' ) }</span>;
	}
	if ( poll.opens ) {
		return <>
			<span className="alpl-state is-scheduled">{ __( 'Scheduled', 'softicon-poll' ) }</span>
			<small>{ sprintf(
				/* translators: %s: the date and time the poll opens */
				__( 'Opens %s', 'softicon-poll' ),
				poll.opens
			) }</small>
		</>;
	}
	return <>
		<span className={ 'alpl-state ' + ( poll.open ? 'is-open' : 'is-closed' ) }>{ poll.open ? __( 'Open', 'softicon-poll' ) : __( 'Closed', 'softicon-poll' ) }</span>
		{ poll.ends && <small>{ sprintf(
			/* translators: %s: the date and time the poll closes */
			__( 'Ends %s', 'softicon-poll' ),
			poll.ends
		) }</small> }
	</>;
};

const Row = ( { poll, config, play } ) => {
	// the vote log or the written answers, under the row
	const [ open, setOpen ] = useState( '' );
	const toggle = ( name ) => setOpen( open === name ? '' : name );
	return <>
		<tr>
			<td className="alpl-polls-question">
				<strong>{ poll.question || <em>{ __( '(no question)', 'softicon-poll' ) }</em> }</strong>
				<span className="alpl-poll-links">
					{ poll.found && <button type="button" className="alpl-poll-link" aria-expanded={ 'votes' === open } onClick={ () => toggle( 'votes' ) }>
						<span className="dashicons dashicons-list-view" aria-hidden="true" />
						{ 'votes' === open ? __( 'Hide votes', 'softicon-poll' ) : __( 'Votes', 'softicon-poll' ) }
					</button> }
					{ !! poll.voters && config.export && <a className="alpl-poll-link" href={ exportUrl( config, { poll: poll.id, type: 'votes' } ) }
						title={ __( 'Every vote, one row per voter, as a CSV file for Excel, Numbers or Google Sheets', 'softicon-poll' ) }>
						<span className="dashicons dashicons-download" aria-hidden="true" />
						{ __( 'Votes CSV', 'softicon-poll' ) }
					</a> }
					{ !! poll.voters && config.export && <a className="alpl-poll-link" href={ exportUrl( config, { poll: poll.id, type: 'summary' } ) }
						title={ __( 'The votes and percent of each answer, as a CSV file', 'softicon-poll' ) }>
						<span className="dashicons dashicons-media-spreadsheet" aria-hidden="true" />
						{ __( 'Summary CSV', 'softicon-poll' ) }
					</a> }
					{ poll.other && <button type="button" className="alpl-poll-link" aria-expanded={ 'written' === open } onClick={ () => toggle( 'written' ) }>
						<span className="dashicons dashicons-format-quote" aria-hidden="true" />
						{ 'written' === open ? __( 'Hide written answers', 'softicon-poll' ) : __( 'Written answers', 'softicon-poll' ) }
					</button> }
					{ poll.found && config.duplicate && <a className="alpl-poll-link" href={ duplicateUrl( config, poll.id ) }
						title={ __( 'A new poll under All Polls with the same question, answers and settings, without the votes', 'softicon-poll' ) }>
						<span className="dashicons dashicons-admin-page" aria-hidden="true" />
						{ __( 'Duplicate', 'softicon-poll' ) }
					</a> }
					{ poll.embed && <button type="button" className="alpl-poll-link" aria-expanded={ 'embed' === open } onClick={ () => toggle( 'embed' ) }
						title={ __( 'Code to show this poll on another website', 'softicon-poll' ) }>
						<span className="dashicons dashicons-editor-code" aria-hidden="true" />
						{ __( 'Embed', 'softicon-poll' ) }
					</button> }
					{ /* links added by an add-on such as SoftIcon Poll Pro (its Analytics) */ }
					{ applyFilters( 'alpl.dashboard.pollLinks', null, poll ) }
				</span>
			</td>
			<td className="alpl-polls-post">
				{ poll.post.edit ? <a href={ poll.post.edit }>{ poll.post.title }</a> : poll.post.title }
				<small>
					{ poll.post.type }
					{ poll.post.status && <> · <span className="alpl-polls-status">{ poll.post.status }</span></> }
					{ poll.post.view && <> · <a href={ poll.post.view } target="_blank" rel="noopener noreferrer">{ __( 'View', 'softicon-poll' ) }</a></> }
				</small>
			</td>
			<td className="alpl-polls-state"><State poll={ poll } /></td>
			<td className="alpl-polls-voters">{ poll.voters.toLocaleString() }</td>
			<td className="alpl-polls-code">
				{ poll.shortcode ? <Code text={ poll.shortcode } label={ sprintf(
					/* translators: %s: the poll's question */
					__( 'Copy the shortcode of %s', 'softicon-poll' ),
					poll.question || poll.post.title
				) } /> : <span className="alpl-muted" title={ __( 'Only polls made under Poll → All Polls have a shortcode.', 'softicon-poll' ) }>—</span> }
			</td>
		</tr>
		{ 'written' === open && <tr className="alpl-polls-written"><td colSpan="5"><Written pollId={ poll.id } /></td></tr> }
		{ 'embed' === open && <tr className="alpl-polls-written alpl-polls-embed"><td colSpan="5">
			<p className="alpl-card-note">{ __( 'Paste this code on another website, such as a partner\'s site or a landing page. The poll shows there and the votes come to this site.', 'softicon-poll' ) }</p>
			<Code text={ poll.embed } label={ __( 'Copy the embed code', 'softicon-poll' ) } />
		</td></tr> }
		{ 'votes' === open && <tr className="alpl-polls-written"><td colSpan="5"><VoteLog pollId={ poll.id } play={ play } /></td></tr> }
	</>;
};

const Polls = ( { config, play } ) => {
	const { data, error, loading } = useApi( '/softicon-poll/v1/dashboard/polls' );
	const [ query, setQuery ] = useState( '' );

	if ( loading || error ) {
		return <Status error={ error } />;
	}
	if ( ! data.polls.length ) {
		return <Empty config={ config } />;
	}

	const words = query.trim().toLowerCase();
	const found = data.polls.filter( ( poll ) => ! words || ( poll.question + ' ' + poll.post.title ).toLowerCase().includes( words ) );

	return <section className="alpl-polls">
		<header>
			<div>
				<h2>{ __( 'Your polls', 'softicon-poll' ) }</h2>
				<p>{ data.more ? sprintf(
					/* translators: %d: the number of polls shown */
					__( 'The newest %d polls on this site.', 'softicon-poll' ),
					data.limit
				) : sprintf(
					/* translators: %d: the number of polls */
					_n( '%d poll on this site, in pages, posts, patterns, templates and under All Polls.', '%d polls on this site, in pages, posts, patterns, templates and under All Polls.', data.polls.length, 'softicon-poll' ),
					data.polls.length
				) }</p>
			</div>
			<div className="alpl-filter">
				<span className="dashicons dashicons-search" aria-hidden="true" />
				<input type="search" value={ query } onChange={ ( event ) => setQuery( event.target.value ) } placeholder={ __( 'Search polls', 'softicon-poll' ) } aria-label={ __( 'Search polls', 'softicon-poll' ) } />
			</div>
			{ config.export && <a className="alpl-btn alpl-btn-line" href={ exportUrl( config, { poll: 'all' } ) }>{ __( 'Export all (CSV)', 'softicon-poll' ) }</a> }
			<a className="alpl-btn alpl-btn-coral" href={ config.urls.newPoll }>{ __( 'Add a poll', 'softicon-poll' ) }</a>
		</header>
		<div className="alpl-polls-scroll">
			<table className="alpl-polls-table">
				<thead>
					<tr>
						<th scope="col">{ __( 'Question', 'softicon-poll' ) }</th>
						<th scope="col">{ __( 'Where', 'softicon-poll' ) }</th>
						<th scope="col">{ __( 'Status', 'softicon-poll' ) }</th>
						<th scope="col" className="alpl-polls-voters">{ __( 'Voters', 'softicon-poll' ) }</th>
						<th scope="col">{ __( 'Shortcode', 'softicon-poll' ) }</th>
					</tr>
				</thead>
				<tbody>
					{ found.map( ( poll ) => <Row key={ poll.id } poll={ poll } config={ config } play={ play } /> ) }
					{ ! found.length && <tr className="alpl-polls-none"><td colSpan="5">{ __( 'No poll matches your search.', 'softicon-poll' ) }</td></tr> }
				</tbody>
			</table>
		</div>
	</section>;
};

export default Polls;

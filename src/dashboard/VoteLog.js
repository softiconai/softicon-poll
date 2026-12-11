// Every vote of a poll, newest first, with a Delete link each, and votes added by hand (includes/class-vote-log.php);
// under a poll on the Polls tab
import apiFetch from '@wordpress/api-fetch';
import { addQueryArgs } from '@wordpress/url';
import { useEffect, useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import Watch from './Watch';
import { videos } from '../utils/videos';

const Voter = ( { vote } ) => {
	if ( vote.byHand ) {
		return <span className="alpl-log-hand" title={ vote.user ? sprintf(
			/* translators: %s: the name of the admin who added the vote */
			__( 'Added by %s', 'softicon-poll' ),
			vote.user.name
		) : undefined }>{ __( 'Added by hand', 'softicon-poll' ) }</span>;
	}
	let who = vote.user?.name;
	if ( vote.user?.edit ) {
		who = <a href={ vote.user.edit }>{ vote.user.name }</a>;
	}
	return <>
		{ vote.user ? who : <span className="alpl-log-code" title={ __( 'A visitor who was not logged in. The IP address is never saved; the same code means the same visitor.', 'softicon-poll' ) }>
			{ sprintf(
				/* translators: %s: a short code for a visitor */
				__( 'Visitor %s', 'softicon-poll' ),
				vote.code
			) }
		</span> }
		{ ( vote.name || vote.email ) && <small className="alpl-log-contact">
			{ vote.name }{ vote.name && vote.email && ' · ' }{ vote.email && <a href={ 'mailto:' + vote.email }>{ vote.email }</a> }
		</small> }
		{ !! vote.fields?.length && <small className="alpl-log-contact">{ vote.fields.join( ' · ' ) }</small> }
	</>;
};

const AddVotes = ( { pollId, data, onAdded } ) => {
	const [ option, setOption ] = useState( '' );
	const [ count, setCount ] = useState( 1 );
	const [ busy, setBusy ] = useState( false );
	const [ notice, setNotice ] = useState( null );
	const chosen = option || data.options[ 0 ]?.id || '';

	const add = ( event ) => {
		event.preventDefault();
		setBusy( true );
		setNotice( null );
		apiFetch( { path: '/softicon-poll/v1/dashboard/votes/' + pollId, method: 'POST', data: { option: chosen, count } } ).then( ( result ) => {
			setNotice( { ok: true, text: sprintf(
				/* translators: %s: a number of votes */
				_n( '%s vote added.', '%s votes added.', result.added, 'softicon-poll' ),
				result.added.toLocaleString()
			) } );
			setCount( 1 );
			onAdded();
		}, ( error ) => setNotice( { ok: false, text: error.message } ) ).finally( () => setBusy( false ) );
	};

	return <form className="alpl-log-add" onSubmit={ add }>
		<strong>{ __( 'Add votes by hand', 'softicon-poll' ) }</strong>
		<span className="alpl-card-note">{ __( 'Votes counted somewhere else, such as on paper or by a show of hands.', 'softicon-poll' ) }</span>
		<label className="screen-reader-text" htmlFor={ 'alpl-add-option-' + pollId }>{ __( 'Answer', 'softicon-poll' ) }</label>
		<select id={ 'alpl-add-option-' + pollId } value={ chosen } onChange={ ( event ) => setOption( event.target.value ) }>
			{ data.options.map( ( item ) => <option key={ item.id } value={ item.id }>{ item.text }</option> ) }
		</select>
		<label className="screen-reader-text" htmlFor={ 'alpl-add-count-' + pollId }>{ __( 'Number of votes', 'softicon-poll' ) }</label>
		<input id={ 'alpl-add-count-' + pollId } type="number" min="1" max={ data.max } value={ count } onChange={ ( event ) => setCount( Math.max( 1, Math.min( data.max, parseInt( event.target.value, 10 ) || 1 ) ) ) } />
		<button type="submit" className="alpl-btn alpl-btn-line" disabled={ busy || ! chosen }>{ busy ? __( 'Adding…', 'softicon-poll' ) : __( 'Add', 'softicon-poll' ) }</button>
		{ notice && <span role={ notice.ok ? 'status' : 'alert' } className={ notice.ok ? 'alpl-saved' : 'alpl-error' }>{ notice.text }</span> }
	</form>;
};

const VoteLog = ( { pollId, play } ) => {
	const [ page, setPage ] = useState( 1 );
	const [ reload, setReload ] = useState( 0 );
	const [ state, setState ] = useState( { loading: true } );

	useEffect( () => {
		let live = true;
		apiFetch( { path: addQueryArgs( '/softicon-poll/v1/dashboard/votes/' + pollId, { page } ) } )
			.then( ( data ) => live && setState( { data } ), ( error ) => live && setState( { error: error.message } ) );
		return () => {
			live = false;
		};
	}, [ pollId, page, reload ] );

	const remove = ( vote ) => {
		// eslint-disable-next-line no-alert
		if ( ! window.confirm( __( 'Delete this vote? It is taken out of the results, with its written answer and details. This cannot be undone.', 'softicon-poll' ) ) ) {
			return;
		}
		apiFetch( { path: '/softicon-poll/v1/dashboard/votes/' + pollId + '/' + vote.voter, method: 'DELETE' } ).then( () => setReload( reload + 1 ), ( error ) => {
			// eslint-disable-next-line no-alert
			window.alert( error.message );
		} );
	};

	const { data } = state;
	return <section className="alpl-card alpl-log">
		<header className="alpl-written-head">
			<h3 className="alpl-card-title">{ __( 'Votes', 'softicon-poll' ) }</h3>
			{ data && <span className="alpl-card-note">{ sprintf(
				/* translators: %s: a number of people */
				_n( '%s person voted', '%s people voted', data.total, 'softicon-poll' ),
				data.total.toLocaleString()
			) }</span> }
		</header>
		{ play && <p className="alpl-card-note">{ __( 'A fake or test vote? Delete just that one. Votes counted on paper? Add them below.', 'softicon-poll' ) } <Watch video={ videos.clean } title={ __( 'Delete fake votes with the vote log', 'softicon-poll' ) } play={ play } /></p> }
		{ state.loading && <p className="alpl-card-note">{ __( 'Loading…', 'softicon-poll' ) }</p> }
		{ state.error && <p role="alert">{ state.error }</p> }
		{ data && ! data.votes.length && <p className="alpl-card-note">{ __( 'Nobody has voted yet.', 'softicon-poll' ) }</p> }
		{ data && !! data.votes.length && <div className="alpl-polls-scroll">
			<table className="alpl-log-table">
				<thead>
					<tr>
						<th scope="col">{ __( 'When', 'softicon-poll' ) }</th>
						<th scope="col">{ __( 'Answer', 'softicon-poll' ) }</th>
						<th scope="col">{ __( 'Voter', 'softicon-poll' ) }</th>
						<th scope="col"><span className="screen-reader-text">{ __( 'Actions', 'softicon-poll' ) }</span></th>
					</tr>
				</thead>
				<tbody>
					{ data.votes.map( ( vote ) => <tr key={ vote.voter }>
						<td className="alpl-log-when">{ vote.when }</td>
						<td>
							{ vote.answers.join( ', ' ) || '—' }
							{ vote.written && <small className="alpl-log-written">“{ vote.written }”</small> }
						</td>
						<td className="alpl-log-voter"><Voter vote={ vote } /></td>
						<td className="alpl-log-actions"><button type="button" className="button-link alpl-written-delete" onClick={ () => remove( vote ) }>{ __( 'Delete', 'softicon-poll' ) }</button></td>
					</tr> ) }
				</tbody>
			</table>
		</div> }
		{ data && data.pages > 1 && <nav className="alpl-written-pages" aria-label={ __( 'Pages of votes', 'softicon-poll' ) }>
			<button type="button" className="alpl-btn alpl-btn-line" disabled={ page <= 1 } onClick={ () => setPage( page - 1 ) }>{ __( 'Newer', 'softicon-poll' ) }</button>
			<span>{ sprintf(
				/* translators: 1: the page shown, 2: the number of pages */
				__( 'Page %1$d of %2$d', 'softicon-poll' ),
				page,
				data.pages
			) }</span>
			<button type="button" className="alpl-btn alpl-btn-line" disabled={ page >= data.pages } onClick={ () => setPage( page + 1 ) }>{ __( 'Older', 'softicon-poll' ) }</button>
		</nav> }
		{ data && !! data.options.length && <AddVotes pollId={ pollId } data={ data } onAdded={ () => {
			setPage( 1 );
			setReload( reload + 1 );
		} } /> }
	</section>;
};

export default VoteLog;

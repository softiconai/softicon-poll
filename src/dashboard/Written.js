// What people wrote in the "Other" answer, newest first (includes/class-other.php); on the Polls tab and in Pro's Analytics
import apiFetch from '@wordpress/api-fetch';
import { addQueryArgs } from '@wordpress/url';
import { useEffect, useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';

const Written = ( { pollId, refresh } ) => {
	const [ page, setPage ] = useState( 1 );
	const [ state, setState ] = useState( { loading: true } );
	const [ notice, setNotice ] = useState( '' );
	const [ reload, setReload ] = useState( 0 );

	useEffect( () => setPage( 1 ), [ pollId ] );
	useEffect( () => {
		let live = true;
		apiFetch( { path: addQueryArgs( '/softicon-poll/v1/dashboard/answers/' + pollId, { page } ) } )
			.then( ( data ) => live && setState( { data } ), ( error ) => live && setState( { error: error.message } ) );
		return () => {
			live = false;
		};
	}, [ pollId, page, refresh, reload ] );

	const remove = ( id ) => {
		// eslint-disable-next-line no-alert
		if ( ! window.confirm( __( 'Delete this answer? The vote stays counted.', 'softicon-poll' ) ) ) {
			return;
		}
		apiFetch( { path: '/softicon-poll/v1/dashboard/answers/' + pollId + '/' + id, method: 'DELETE' } ).then( () => setState( ( old ) => ( {
			data: { ...old.data, answers: old.data.answers.filter( ( answer ) => answer.id !== id ), total: old.data.total - 1 },
		} ) ) );
	};

	// the text becomes one of the poll's answers; the votes of everyone who wrote it move there
	const promote = ( answer ) => {
		// eslint-disable-next-line no-alert
		if ( ! window.confirm( sprintf(
			/* translators: %s: what a visitor wrote */
			__( 'Add "%s" as an answer of the poll? It shows on the page for everyone, and the votes of people who wrote it move there. If the post is open in the editor, reload it after this.', 'softicon-poll' ),
			answer.text
		) ) ) {
			return;
		}
		apiFetch( { path: '/softicon-poll/v1/dashboard/answers/' + pollId + '/' + answer.id + '/promote', method: 'POST' } ).then( ( result ) => {
			setNotice( sprintf(
				/* translators: 1: the new answer, 2: a number of votes */
				_n( '"%1$s" is now an answer, with %2$s vote.', '"%1$s" is now an answer, with %2$s votes.', result.moved, 'softicon-poll' ),
				result.text,
				result.moved.toLocaleString()
			) );
			setPage( 1 );
			setReload( ( n ) => n + 1 );
		}, ( error ) => setNotice( error.message ) );
	};

	const { data } = state;
	return <section className="alpl-card alpl-written">
		<header className="alpl-written-head">
			<h3 className="alpl-card-title">{ __( 'Written answers', 'softicon-poll' ) }</h3>
			{ data && <span className="alpl-card-note">{ sprintf(
				/* translators: %s: a number of answers */
				_n( '%s answer in "Other"', '%s answers in "Other"', data.total, 'softicon-poll' ),
				data.total.toLocaleString()
			) }</span> }
		</header>
		{ state.error && <p role="alert">{ state.error }</p> }
		{ notice && <p className="alpl-card-note" role="status">{ notice }</p> }
		{ !! data?.top?.length && <div className="alpl-written-top">
			<h4>{ __( 'Written most often', 'softicon-poll' ) }</h4>
			<ul>
				{ data.top.map( ( answer ) => <li key={ answer.id }>
					<span>{ answer.text }</span>
					<small>{ sprintf(
						/* translators: %s: a number of people */
						_n( '%s person', '%s people', answer.people, 'softicon-poll' ),
						answer.people.toLocaleString()
					) }</small>
					<button type="button" className="alpl-btn alpl-btn-line" onClick={ () => promote( answer ) }>{ __( 'Add as answer', 'softicon-poll' ) }</button>
				</li> ) }
			</ul>
		</div> }
		{ data && ! data.answers.length && <p className="alpl-card-note">{ __( 'Nobody has written an answer yet.', 'softicon-poll' ) }</p> }
		{ data && !! data.answers.length && <ul className="alpl-written-list">
			{ data.answers.map( ( answer ) => <li key={ answer.id }>
				<p className="alpl-written-text">{ answer.text }</p>
				<small className="alpl-written-when">{ answer.when }</small>
				<button type="button" className="button-link alpl-written-add" onClick={ () => promote( answer ) }>{ __( 'Add as answer', 'softicon-poll' ) }</button>
				<button type="button" className="button-link alpl-written-delete" onClick={ () => remove( answer.id ) }>{ __( 'Delete', 'softicon-poll' ) }</button>
			</li> ) }
		</ul> }
		{ data && data.pages > 1 && <nav className="alpl-written-pages" aria-label={ __( 'Pages of written answers', 'softicon-poll' ) }>
			<button type="button" className="alpl-btn alpl-btn-line" disabled={ page <= 1 } onClick={ () => setPage( page - 1 ) }>{ __( 'Newer', 'softicon-poll' ) }</button>
			<span>{ sprintf(
				/* translators: 1: the page shown, 2: the number of pages */
				__( 'Page %1$d of %2$d', 'softicon-poll' ),
				page,
				data.pages
			) }</span>
			<button type="button" className="alpl-btn alpl-btn-line" disabled={ page >= data.pages } onClick={ () => setPage( page + 1 ) }>{ __( 'Older', 'softicon-poll' ) }</button>
		</nav> }
	</section>;
};

export default Written;

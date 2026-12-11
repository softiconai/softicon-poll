// Polls from WP-Polls, YOP Poll and Democracy Poll (includes/class-import.php): shown only when one of them left its
// tables on this site. Each click imports every poll not imported yet, 20 per request.
import apiFetch from '@wordpress/api-fetch';
import { useEffect, useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import Watch from './Watch';
import { videos } from '../utils/videos';

const PATH = '/softicon-poll/v1/dashboard/import';

const Import = ( { play } ) => {
	const [ sources, setSources ] = useState( null );
	const [ votes, setVotes ] = useState( true );
	const [ busy, setBusy ] = useState( '' );
	const [ notice, setNotice ] = useState( null );

	// only the plugins that left polls behind
	const load = () => apiFetch( { path: PATH } ).then( ( data ) => setSources( data.sources.filter( ( source ) => source.polls ) ), () => setSources( [] ) );
	useEffect( () => {
		load();
	}, [] );

	if ( ! sources?.length ) {
		return null;
	}

	const run = async ( source ) => {
		setBusy( source.key );
		setNotice( null );
		let created = 0;
		let counted = 0;
		try {
			let more = true;
			while ( more ) {
				const data = await apiFetch( { path: PATH, method: 'POST', data: { source: source.key, votes } } );
				created += data.created;
				counted += data.votes;
				more = data.more;
			}
			setNotice( { ok: true, text: sprintf(
				/* translators: 1: a number of polls, 2: a number of votes, 3: the other plugin's name */
				_n( '%1$s poll with %2$s votes imported from %3$s.', '%1$s polls with %2$s votes imported from %3$s.', created, 'softicon-poll' ),
				created.toLocaleString(),
				counted.toLocaleString(),
				source.name
			) } );
		} catch ( error ) {
			setNotice( { ok: false, text: error.message } );
		}
		setBusy( '' );
		load();
	};

	return <div className="alpl-card alpl-settings-card alpl-import">
		<h2 className="alpl-card-title">{ __( 'Import polls', 'softicon-poll' ) }</h2>
		<p className="alpl-card-note">{ __( 'Moving from another poll plugin? Its polls become polls under Poll → All Polls, with their answers, multiple choice, closed state, end date and vote counts. Its tables are only read, nothing there changes.', 'softicon-poll' ) }</p>
		<p className="alpl-card-note">{ __( 'Then turn the old plugin off: its shortcodes in your posts, such as [poll id="3"], show the new polls by themselves.', 'softicon-poll' ) } <Watch video={ videos.switch } title={ __( 'Move from WP-Polls, YOP Poll or Democracy Poll', 'softicon-poll' ) } play={ play } /></p>
		<ul className="alpl-import-list">
			{ sources.map( ( source ) => {
				const left = Math.max( 0, source.polls - source.imported );
				return <li key={ source.key }>
					<span><strong>{ source.name }</strong> { sprintf(
						/* translators: 1: a number of polls, 2: how many of them are imported */
						_n( '%1$s poll, %2$s imported', '%1$s polls, %2$s imported', source.polls, 'softicon-poll' ),
						source.polls.toLocaleString(),
						source.imported.toLocaleString()
					) }</span>
					<button type="button" className="alpl-btn alpl-btn-coral" disabled={ !! busy || ! left } onClick={ () => run( source ) }>
						{ busy === source.key ? __( 'Importing…', 'softicon-poll' ) : __( 'Import', 'softicon-poll' ) }
					</button>
				</li>;
			} ) }
		</ul>
		<label className="alpl-check" htmlFor="alpl-import-votes">
			<input id="alpl-import-votes" type="checkbox" checked={ votes } onChange={ ( event ) => setVotes( event.target.checked ) } />
			{ __( 'Bring the vote counts too. They show as votes added by hand, dated the day the poll was made; people who voted before can vote again, because the old plugin keeps IP addresses and this one never does.', 'softicon-poll' ) }
		</label>
		{ notice && <p className={ notice.ok ? 'alpl-saved' : 'alpl-error' } role={ notice.ok ? 'status' : 'alert' }>{ notice.text }</p> }
	</div>;
};

export default Import;

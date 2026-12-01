import apiFetch from '@wordpress/api-fetch';
import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { addQueryArgs } from '@wordpress/url';

// a CSV download from admin-post.php (includes/class-export.php, which checks the nonce)
export const exportUrl = ( config, args ) => addQueryArgs( config.export.url, { action: config.export.action, _wpnonce: config.export.nonce, ...args } );

// the same for a copy of a poll (includes/class-duplicate.php)
export const duplicateUrl = ( config, pollId ) => addQueryArgs( config.duplicate.url, { action: config.duplicate.action, _wpnonce: config.duplicate.nonce, poll: pollId } );

// a GET kept for the life of the page, so going back to a tab does not load it again
const cache = {};

export const useApi = ( path ) => {
	const [ state, setState ] = useState( () => cache[ path ] || { loading: true } );
	useEffect( () => {
		if ( cache[ path ] ) {
			return;
		}
		let live = true;
		apiFetch( { path } )
			.then( ( data ) => ( { data } ), ( error ) => ( { error: error.message || __( 'Something went wrong. Please try again.', 'softicon-poll' ) } ) )
			.then( ( result ) => {
				cache[ path ] = result;
				if ( live ) {
					setState( result );
				}
			} );
		return () => {
			live = false;
		};
	}, [ path ] );
	return state;
};

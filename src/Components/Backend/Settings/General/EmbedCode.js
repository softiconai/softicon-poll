import { __ } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import { Button, TextareaControl } from '@wordpress/components';

// the iframe code of the Embed panel, with a Copy button (the clipboard API needs https; http copies from the box)
const EmbedCode = ( { code } ) => {
	const [ copied, setCopied ] = useState( false );
	const copy = ( event ) => {
		const button = event.currentTarget;
		const done = () => {
			setCopied( true );
			setTimeout( () => setCopied( false ), 1600 );
		};
		if ( window.navigator.clipboard && window.isSecureContext ) {
			window.navigator.clipboard.writeText( code ).then( done ).catch( () => {} );
			return;
		}
		const box = button.closest( '.alplEmbedCode' ).querySelector( 'textarea' );
		box.select();
		if ( box.ownerDocument.execCommand( 'copy' ) ) {
			done();
		}
	};
	return <div className="alplEmbedCode">
		<TextareaControl label={ __( 'Embed code', 'softicon-poll' ) } value={ code } readOnly rows={ 4 } onChange={ () => {} } onFocus={ ( event ) => event.target.select() } __nextHasNoMarginBottom />
		<Button variant="secondary" size="compact" onClick={ copy }>{ copied ? __( 'Copied', 'softicon-poll' ) : __( 'Copy the code', 'softicon-poll' ) }</Button>
	</div>;
};

export default EmbedCode;

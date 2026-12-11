import { __ } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import { MediaUpload, MediaUploadCheck, store as blockEditorStore } from '@wordpress/block-editor';
import { Button, ColorPalette, Dropdown, TextControl } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { icons } from '../../utils/icons';
import { safeColor } from '../../utils/functions';

// the same links includes/class-media.php plays: YouTube, Vimeo, or a video or sound file
const MEDIA_URL = /^https?:\/\/(?:(?:www\.|m\.|music\.)?youtube(?:-nocookie)?\.com\/|youtu\.be\/|(?:player\.)?vimeo\.com\/|.+\.(?:mp4|m4v|webm|ogv|mov|mp3|m4a|ogg|oga|wav|aac|flac)(?:[?#]|$))/i;

export const mediaName = ( media ) => {
	const url = media?.url || '';
	if ( /youtu\.?be/i.test( url ) ) {
		return __( 'YouTube video', 'softicon-poll' );
	}
	if ( /vimeo\.com/i.test( url ) ) {
		return __( 'Vimeo video', 'softicon-poll' );
	}
	return media?.title || decodeURIComponent( url.split( /[?#]/ )[ 0 ].split( '/' ).pop() || '' );
};

const Popover = ( { title, children } ) => <div className="alplAnswerPopover">
	<p className="alplAnswerPopoverTitle">{ title }</p>
	{ children }
</div>;

// a link field that keeps what is typed and saves it on Apply or Enter
const UrlForm = ( { label, value, placeholder, help, valid = () => true, onSave, onClose } ) => {
	const [ url, setUrl ] = useState( value || '' );
	const ok = ! url.trim() || valid( url.trim() );
	const save = ( event ) => {
		event.preventDefault();
		if ( ok ) {
			onSave( url.trim() );
			onClose();
		}
	};
	return <form onSubmit={ save } className="alplStack">
		<TextControl type="url" label={ label } value={ url } placeholder={ placeholder } onChange={ setUrl } __next40pxDefaultSize __nextHasNoMarginBottom />
		{ help && <p className="alplHelp">{ help }</p> }
		{ ! ok && <p className="alplHelp alplWarn">{ __( 'This link cannot be used here.', 'softicon-poll' ) }</p> }
		<div className="alplButtons">
			<Button variant="primary" size="small" type="submit" disabled={ ! ok }>{ __( 'Apply', 'softicon-poll' ) }</Button>
			{ value && <Button variant="tertiary" size="small" isDestructive onClick={ () => {
				onSave( '' );
				onClose();
			} }>{ __( 'Remove', 'softicon-poll' ) }</Button> }
		</div>
	</form>;
};

// a link, a bar color and a video or sound for one answer, beside its image button
const AnswerTools = ( { option, onChange } ) => {
	// the theme's colors
	const palette = useSelect( ( select ) => select( blockEditorStore ).getSettings().colors || [], [] );
	const color = safeColor( option.color );
	const pickMedia = ( onClose ) => ( media ) => {
		onChange( { media: { id: media.id, url: media.url, title: media.title || '' } } );
		onClose();
	};

	return <>
		<Dropdown popoverProps={ { placement: 'bottom-end' } }
			renderToggle={ ( { isOpen, onToggle } ) => <Button size="small" icon={ icons.media } label={ option.media?.url ? __( 'Change video or sound', 'softicon-poll' ) : __( 'Add video or sound', 'softicon-poll' ) } isPressed={ !! option.media?.url } onClick={ onToggle } aria-expanded={ isOpen } /> }
			renderContent={ ( { onClose } ) => <Popover title={ __( 'Video or sound', 'softicon-poll' ) }>
				<MediaUploadCheck>
					<MediaUpload allowedTypes={ [ 'video', 'audio' ] } value={ option.media?.id } onSelect={ pickMedia( onClose ) }
						render={ ( { open } ) => <Button variant="secondary" size="small" onClick={ open }>{ __( 'Media Library', 'softicon-poll' ) }</Button> } />
				</MediaUploadCheck>
				<UrlForm label={ __( 'Or paste a link', 'softicon-poll' ) } value={ option.media?.id ? '' : option.media?.url } placeholder="https://youtu.be/…"
					help={ __( 'YouTube, Vimeo, or an MP4 or MP3 file. YouTube and Vimeo load only when the visitor clicks play.', 'softicon-poll' ) }
					valid={ ( url ) => MEDIA_URL.test( url ) }
					onSave={ ( url ) => onChange( { media: url ? { url } : undefined } ) } onClose={ onClose } />
				{ option.media?.id && <Button variant="tertiary" size="small" isDestructive onClick={ () => {
					onChange( { media: undefined } );
					onClose();
				} }>{ __( 'Remove', 'softicon-poll' ) }</Button> }
			</Popover> } />

		<Dropdown popoverProps={ { placement: 'bottom-end' } }
			renderToggle={ ( { isOpen, onToggle } ) => <Button size="small" icon={ icons.link } label={ option.link ? __( 'Change link', 'softicon-poll' ) : __( 'Add link', 'softicon-poll' ) } isPressed={ !! option.link } onClick={ onToggle } aria-expanded={ isOpen } /> }
			renderContent={ ( { onClose } ) => <Popover title={ __( 'Link', 'softicon-poll' ) }>
				<UrlForm label={ __( 'A page about this answer', 'softicon-poll' ) } value={ option.link } placeholder="https://"
					help={ __( 'A small link icon beside the answer opens it in a new tab, such as the product or the person.', 'softicon-poll' ) }
					valid={ ( url ) => /^(https?:\/\/|\/)/i.test( url ) }
					onSave={ ( link ) => onChange( { link: link || undefined } ) } onClose={ onClose } />
			</Popover> } />

		<Dropdown popoverProps={ { placement: 'bottom-end' } }
			renderToggle={ ( { isOpen, onToggle } ) => <Button size="small" className="alplColorTool" label={ __( 'Bar color', 'softicon-poll' ) } onClick={ onToggle } aria-expanded={ isOpen }
				icon={ color ? <span className="alplColorDot" style={ { background: color } } /> : icons.color } /> }
			renderContent={ () => <Popover title={ __( 'Bar color', 'softicon-poll' ) }>
				<p className="alplHelp">{ __( 'The color of this answer in the results, such as a team or brand color. Empty: the accent color.', 'softicon-poll' ) }</p>
				<ColorPalette colors={ palette } value={ option.color || '' } onChange={ ( val ) => onChange( { color: val || undefined } ) } clearable />
			</Popover> } />
	</>;
};

export default AnswerTools;

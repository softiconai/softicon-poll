import { __ } from '@wordpress/i18n';
import { registerBlockType } from '@wordpress/blocks';
import { InnerBlocks, InspectorControls, useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';
import { PanelBody, TextControl, ToggleControl } from '@wordpress/components';
import metadata from './block.json';
import { blockIcon } from '../utils/icons';
import './style.scss';

// two questions to start with; the author adds more with the + under the last one
const TEMPLATE = [ [ 'softicon/poll' ], [ 'softicon/poll' ] ];

const Edit = ( { attributes, setAttributes } ) => {
	const { oneByOne, progress, submitText, thanks } = attributes;
	const blockProps = useBlockProps( { className: 'alpl_survey' } );
	const innerBlocksProps = useInnerBlocksProps( blockProps, { template: TEMPLATE, renderAppender: InnerBlocks.ButtonBlockAppender } );
	return <>
		<InspectorControls>
			<PanelBody title={ __( 'Survey', 'softicon-poll' ) }>
				<ToggleControl __nextHasNoMarginBottom label={ __( 'One question at a time', 'softicon-poll' ) } checked={ oneByOne } onChange={ ( value ) => setAttributes( { oneByOne: value } ) }
					help={ oneByOne ? __( 'Next and Back buttons, the answers are sent after the last question.', 'softicon-poll' ) : __( 'Every question on one form, with one button under them.', 'softicon-poll' ) } />
				{ oneByOne && <ToggleControl __nextHasNoMarginBottom label={ __( 'Show progress', 'softicon-poll' ) } checked={ progress } onChange={ ( value ) => setAttributes( { progress: value } ) }
					help={ __( '"Question 2 of 5" and a bar above the buttons.', 'softicon-poll' ) } /> }
				<TextControl __next40pxDefaultSize __nextHasNoMarginBottom label={ __( 'Send button text', 'softicon-poll' ) } value={ submitText } placeholder={ __( 'Send answers', 'softicon-poll' ) } onChange={ ( value ) => setAttributes( { submitText: value } ) } />
				<TextControl __next40pxDefaultSize __nextHasNoMarginBottom label={ __( 'Thank-you message', 'softicon-poll' ) } value={ thanks } placeholder={ __( 'Thanks! Your answers were saved.', 'softicon-poll' ) } onChange={ ( value ) => setAttributes( { thanks: value } ) }
					help={ __( 'Shown once every answer is sent. Each question shows its results by its own settings.', 'softicon-poll' ) } />
			</PanelBody>
		</InspectorControls>
		<div { ...innerBlocksProps } />
	</>;
};

registerBlockType( metadata, {
	icon: blockIcon,
	edit: Edit,
	// the Poll blocks are saved in the post; the wrapper comes from render.php
	save: () => <InnerBlocks.Content />,
} );

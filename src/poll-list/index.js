import { __ } from '@wordpress/i18n';
import { registerBlockType } from '@wordpress/blocks';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, Placeholder, RangeControl, ToggleControl } from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';
import metadata from './block.json';
import { blockIcon } from '../utils/icons';
import { Tiles } from '../vendor/softicon-tools/components/Panels';
import './style.scss';

const shows = [
	{ value: 'list', label: __( 'List', 'softicon-poll' ) },
	{ value: 'latest', label: __( 'Newest', 'softicon-poll' ) },
	{ value: 'random', label: __( 'Random', 'softicon-poll' ) },
];

const help = {
	list: __( 'The newest polls, one under the other.', 'softicon-poll' ),
	latest: __( 'Only the newest poll. Publish a new one and it takes its place.', 'softicon-poll' ),
	random: __( 'Each visitor gets one of the newest polls at random, also on a cached page.', 'softicon-poll' ),
};

const Empty = () => <Placeholder icon={ blockIcon } label={ __( 'Poll List', 'softicon-poll' ) }
	instructions={ __( 'No published polls yet. Make one under Poll → All Polls; this block shows them here.', 'softicon-poll' ) } />;

const Edit = ( { attributes, setAttributes } ) => {
	const { show, count, hideClosed, showTitles } = attributes;
	const blockProps = useBlockProps();
	return <>
		<InspectorControls>
			<PanelBody title={ __( 'Polls', 'softicon-poll' ) }>
				<div className="siSettings">
					<Tiles label={ __( 'Show', 'softicon-poll' ) } value={ show } options={ shows } onChange={ ( value ) => setAttributes( { show: value } ) } />
				</div>
				<p className="components-base-control__help">{ help[ show ] || help.list }</p>
				{ 'latest' !== show && <RangeControl label={ 'random' === show ? __( 'Pick from the newest', 'softicon-poll' ) : __( 'Number of polls', 'softicon-poll' ) } value={ count } min={ 1 } max={ 20 }
					onChange={ ( value ) => setAttributes( { count: value || 1 } ) } __next40pxDefaultSize __nextHasNoMarginBottom /> }
				<ToggleControl label={ __( 'Hide closed polls', 'softicon-poll' ) } checked={ hideClosed } onChange={ ( value ) => setAttributes( { hideClosed: value } ) } __nextHasNoMarginBottom />
				<ToggleControl label={ __( 'Show poll titles', 'softicon-poll' ) } help={ __( 'The title each poll has under All Polls, above it.', 'softicon-poll' ) } checked={ showTitles } onChange={ ( value ) => setAttributes( { showTitles: value } ) } __nextHasNoMarginBottom />
				<p className="components-base-control__help">{ __( 'Only polls made under Poll → All Polls show here, not polls inside pages and posts.', 'softicon-poll' ) }</p>
			</PanelBody>
		</InspectorControls>
		<div { ...blockProps }>
			<ServerSideRender block={ metadata.name } attributes={ attributes } EmptyResponsePlaceholder={ Empty } />
		</div>
	</>;
};

registerBlockType( metadata, {
	icon: blockIcon,
	edit: Edit,
	// Dynamic block, the markup comes from render.php.
	save: () => null,
} );

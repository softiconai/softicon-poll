import { __ } from '@wordpress/i18n';
import { registerBlockType } from '@wordpress/blocks';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { CheckboxControl, PanelBody, Placeholder, RangeControl, ToggleControl } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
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

// Poll → Categories; ticked ones limit the list to their polls, none ticked shows every poll
const Categories = ( { value, onChange } ) => {
	const terms = useSelect( ( select ) => select( coreStore ).getEntityRecords( 'taxonomy', 'alpl_poll_category', { per_page: 100, orderby: 'name', order: 'asc', _fields: 'id,name' } ), [] );
	if ( ! terms?.length ) {
		return <p className="components-base-control__help">{ __( 'Sort polls into categories under Poll → Categories to show only some of them here.', 'softicon-poll' ) }</p>;
	}
	const picked = value || [];
	return <fieldset className="alplCategories" style={ { display: 'grid', gap: '8px', margin: '0 0 16px', padding: 0, border: 0 } }>
		<legend className="components-base-control__label">{ __( 'Only these categories', 'softicon-poll' ) }</legend>
		{ terms.map( ( term ) => <CheckboxControl key={ term.id } label={ term.name } checked={ picked.includes( term.id ) } __nextHasNoMarginBottom
			onChange={ ( on ) => onChange( on ? [ ...picked, term.id ] : picked.filter( ( id ) => id !== term.id ) ) } /> ) }
		<p className="components-base-control__help">{ __( 'None ticked: polls of every category.', 'softicon-poll' ) }</p>
	</fieldset>;
};

const Edit = ( { attributes, setAttributes } ) => {
	const { show, count, hideClosed, showTitles, resultsOnly, categories } = attributes;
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
				<Categories value={ categories } onChange={ ( value ) => setAttributes( { categories: value } ) } />
				<ToggleControl label={ __( 'Hide closed polls', 'softicon-poll' ) } checked={ hideClosed } onChange={ ( value ) => setAttributes( { hideClosed: value } ) } __nextHasNoMarginBottom />
				<ToggleControl label={ __( 'Results only', 'softicon-poll' ) } help={ __( 'The results without the answers to vote, such as the winners of closed polls. Each poll\'s own rules still decide who sees its results.', 'softicon-poll' ) } checked={ resultsOnly } onChange={ ( value ) => setAttributes( { resultsOnly: value } ) } __nextHasNoMarginBottom />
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

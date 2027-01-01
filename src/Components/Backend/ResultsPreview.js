import { __, sprintf } from '@wordpress/i18n';
import { RichText } from '@wordpress/block-editor';
import { useEffect, useState } from '@wordpress/element';
import { applyFilters } from '@wordpress/hooks';
import { isFilled, resultRows, totalText, safeColor } from '../../utils/functions';
import { typedOptions } from '../../utils/types';

// a rating's average, like voting.js shows it
const average = ( counts ) => {
	let sum = 0;
	let votes = 0;
	Object.entries( counts ).forEach( ( [ id, count ] ) => {
		sum += parseInt( id.slice( 1 ), 10 ) * count;
		votes += count;
	} );
	return votes ? sprintf(
		/* translators: 1: the average rating, like 4.2, 2: the highest rating, like 5 */
		__( '%1$s out of %2$s', 'softicon-poll' ),
		Math.round( ( sum / votes ) * 10 ) / 10,
		Object.keys( counts ).length
	) : '';
};

// the results as visitors see them; made-up numbers while the poll has no votes, so colors can be tried
const ResultsPreview = ( { attributes, results } ) => {
	const { multiple, resultsFormat, showTotal, sortResults, resultsOrder } = attributes;
	// blank answers are left out on the page too
	const typed = typedOptions( attributes );
	// a rating lists the highest first
	let options = typed || attributes.options.filter( isFilled );
	if ( 'rating' === attributes.pollType && typed ) {
		options = [ ...typed ].reverse();
	}
	const real = !! results?.voters;

	const counts = {};
	options.forEach( ( option, index ) => {
		counts[ option.id ] = real ? results.counts[ option.id ] || 0 : Math.max( 1, ( ( options.length - index ) * 3 ) - 1 );
	} );
	const voters = real ? results.voters : Object.values( counts ).reduce( ( sum, count ) => sum + count, 0 );
	const rows = resultRows( { counts, voters }, resultsFormat );
	// in the order of the page: most or fewest votes first, or A–Z
	const order = resultsOrder || ( sortResults ? 'votes' : '' );
	if ( 'votes' === order ) {
		options = [ ...options ].sort( ( a, b ) => counts[ b.id ] - counts[ a.id ] );
	} else if ( 'fewest' === order ) {
		options = [ ...options ].sort( ( a, b ) => counts[ a.id ] - counts[ b.id ] );
	} else if ( 'az' === order && 'choice' === ( attributes.pollType || 'choice' ) ) {
		const plain = ( option ) => ( option.text || '' ).replace( /<[^>]*>/g, '' ).trim();
		options = [ ...options ].sort( ( a, b ) => plain( a ).localeCompare( plain( b ), undefined, { sensitivity: 'base', numeric: true } ) );
	}

	// the bars grow in once, like on the page
	const [ grown, setGrown ] = useState( false );
	useEffect( () => {
		const frame = requestAnimationFrame( () => setGrown( true ) );
		return () => cancelAnimationFrame( frame );
	}, [] );

	const preview = <div className="alpl_results">
		{ ! real && <p className="alplNotice">{ __( 'Sample results, this poll has no votes yet.', 'softicon-poll' ) }</p> }
		{ 'rating' === attributes.pollType && <p className="alpl_average">{ average( counts ) }</p> }
		<ul className="alpl_rows">
			{ options.map( ( option ) => <li key={ option.id } className={ 'alpl_row' + ( rows[ option.id ].top ? ' is-top' : '' ) } style={ { '--alpl-percent': ( grown ? rows[ option.id ].percent : 0 ) + '%', '--alpl-row-color': safeColor( option.color ) } }>
				<span className="alpl_row_head">
					<span className="alpl_row_label">
						{ option.icon && <span className="alpl_icon" aria-hidden="true">{ option.icon }</span> }
						{ option.short && <span className="alpl_short" aria-hidden="true">{ option.short }</span> }
						{ option.image?.url && <img className="alpl_image" src={ option.image.url } alt="" /> }
						{ option.icon
							? <span className={ 'alpl_text' + ( option.short ? ' screen-reader-text' : '' ) }>{ option.text }</span>
							: <RichText.Content tagName="span" className="alpl_text" value={ option.text } /> }
					</span>
					<span className="alpl_row_value">{ rows[ option.id ].value }</span>
				</span>
				<span className="alpl_bar"><span className="alpl_bar_fill" /></span>
			</li> ) }
		</ul>
		{ showTotal && <div className="alpl_results_foot">
			<span className="alpl_total">{ totalText( voters, multiple ) }</span>
		</div> }
	</div>;
	// an add-on such as SoftIcon Poll Pro may draw the results another way, such as a pie chart
	return applyFilters( 'alpl.block.resultsPreview', preview, { attributes, options, counts, voters, rows, real, grown } );
};

export default ResultsPreview;

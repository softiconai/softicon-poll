import { __, sprintf } from '@wordpress/i18n';
import { Button, CheckboxControl, SelectControl, TextControl, TextareaControl } from '@wordpress/components';
import { FieldHead } from '../../../../vendor/softicon-tools/components/Panels';
import { newOptionId } from '../../../../utils/functions';

// the author's own fields above the Vote button, 10 at most (includes/class-contacts.php checks them again)
const MAX = 10;

const types = [
	{ label: __( 'Short text', 'softicon-poll' ), value: 'text' },
	{ label: __( 'Long text', 'softicon-poll' ), value: 'textarea' },
	{ label: __( 'Number', 'softicon-poll' ), value: 'number' },
	{ label: __( 'Phone', 'softicon-poll' ), value: 'tel' },
	{ label: __( 'Date', 'softicon-poll' ), value: 'date' },
	{ label: __( 'Choice list', 'softicon-poll' ), value: 'select' },
	{ label: __( 'Checkbox', 'softicon-poll' ), value: 'checkbox' },
];

const InfoFields = ( { fields, onChange } ) => {
	const list = Array.isArray( fields ) ? fields : [];
	const update = ( index, patch ) => onChange( list.map( ( field, i ) => ( i === index ? { ...field, ...patch } : field ) ) );

	return <div className="alplStack">
		<FieldHead label={ __( 'More fields', 'softicon-poll' ) } tip={ __( 'Ask for more, such as the city, a phone number, a choice from a list or a checkbox. They are saved with the vote and shown in the vote log and the votes CSV.', 'softicon-poll' ) } />
		{ list.map( ( field, index ) => <div key={ field.id } className="alplFieldCard">
			<TextControl label={ sprintf(
				/* translators: %d: the field's position, like 1 */
				__( 'Field %d', 'softicon-poll' ),
				index + 1
			) } value={ field.label || '' } placeholder={ __( 'City', 'softicon-poll' ) } onChange={ ( label ) => update( index, { label } ) } __next40pxDefaultSize __nextHasNoMarginBottom />
			<SelectControl label={ __( 'Type', 'softicon-poll' ) } value={ field.type || 'text' } options={ types } onChange={ ( type ) => update( index, { type } ) } __next40pxDefaultSize __nextHasNoMarginBottom />
			{ 'select' === field.type && <TextareaControl label={ __( 'Choices, one per line', 'softicon-poll' ) } value={ field.choices || '' } onChange={ ( choices ) => update( index, { choices } ) } rows={ 4 } __nextHasNoMarginBottom /> }
			<div className="alplButtons alplSpread">
				<CheckboxControl label={ __( 'Required', 'softicon-poll' ) } checked={ !! field.required } onChange={ ( required ) => update( index, { required } ) } __nextHasNoMarginBottom />
				<Button variant="tertiary" size="small" isDestructive onClick={ () => onChange( list.filter( ( _, i ) => i !== index ) ) }>{ __( 'Remove', 'softicon-poll' ) }</Button>
			</div>
			{ ! ( field.label || '' ).trim() && <p className="alplHelp alplWarn">{ __( 'A field without a label is not shown.', 'softicon-poll' ) }</p> }
		</div> ) }
		{ list.length < MAX && <Button variant="secondary" size="small" onClick={ () => onChange( [ ...list, { id: newOptionId( list ), label: '', type: 'text', required: false } ] ) }>{ __( 'Add a field', 'softicon-poll' ) }</Button> }
	</div>;
};

export default InfoFields;

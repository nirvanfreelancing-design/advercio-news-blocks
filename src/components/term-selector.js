/**
 * Multi-select for categories or tags (FormTokenField with search).
 */
import { FormTokenField } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import { useState } from '@wordpress/element';
import { decodeEntities } from '@wordpress/html-entities';

/**
 * @param {Object}                  props          Props.
 * @param {string}                  props.taxonomy "category" or "post_tag".
 * @param {number[]}                props.value    Selected term ids.
 * @param {(ids: number[]) => void} props.onChange Called with new ids.
 * @param {string}                  props.label    Label.
 * @param {number}                  props.max      Max terms.
 */
export default function TermSelector( {
	taxonomy,
	value = [],
	onChange,
	label,
	max,
} ) {
	const [ search, setSearch ] = useState( '' );
	const { suggestions, selected } = useSelect(
		( select ) => {
			const { getEntityRecords } = select( coreStore );
			const query = {
				per_page: 20,
				hide_empty: false,
				_fields: 'id,name',
			};
			return {
				suggestions:
					getEntityRecords( 'taxonomy', taxonomy, {
						...query,
						search,
					} ) || [],
				selected: value.length
					? getEntityRecords( 'taxonomy', taxonomy, {
							...query,
							include: value,
							per_page: value.length,
						} ) || []
					: [],
			};
		},
		[ taxonomy, search, value ]
	);

	const known = [ ...selected, ...suggestions ];
	const nameOf = ( id ) => {
		const term = known.find( ( t ) => t.id === id );
		return term ? decodeEntities( term.name ) : `#${ id }`;
	};

	return (
		<FormTokenField
			__next40pxDefaultSize
			__nextHasNoMarginBottom
			label={ label }
			value={ value.map( nameOf ) }
			suggestions={ suggestions.map( ( t ) => decodeEntities( t.name ) ) }
			onInputChange={ setSearch }
			maxLength={ max }
			onChange={ ( tokens ) => {
				const ids = [];
				tokens.forEach( ( token ) => {
					const name =
						typeof token === 'string' ? token : token.value;
					const term = known.find(
						( t ) => decodeEntities( t.name ) === name
					);
					if ( term && ! ids.includes( term.id ) ) {
						ids.push( term.id );
					} else if ( /^#\d+$/.test( name ) ) {
						ids.push( parseInt( name.slice( 1 ), 10 ) );
					}
				} );
				onChange( ids );
			} }
		/>
	);
}

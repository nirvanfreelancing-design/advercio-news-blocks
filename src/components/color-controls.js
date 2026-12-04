/**
 * Colour pickers bound to string attributes (theme palette included).
 */
import { PanelColorSettings } from '@wordpress/block-editor';
import { __ } from '@wordpress/i18n';

/**
 * @param {Object}                  props               Props.
 * @param {Object}                  props.attributes    Attributes.
 * @param {(attrs: Object) => void} props.setAttributes Setter.
 * @param {Array}                   props.colors        [ [ attributeName, label ], … ].
 * @param {string}                  props.title         Panel title.
 */
export default function ColorControls( {
	attributes,
	setAttributes,
	colors,
	title,
} ) {
	return (
		<PanelColorSettings
			title={ title || __( 'Colours', 'advercio-news-blocks' ) }
			initialOpen={ false }
			colorSettings={ colors.map( ( [ name, label ] ) => ( {
				label,
				value: attributes[ name ] || undefined,
				onChange: ( value ) =>
					setAttributes( { [ name ]: value || '' } ),
			} ) ) }
			__experimentalIsRenderedInSidebar
		/>
	);
}

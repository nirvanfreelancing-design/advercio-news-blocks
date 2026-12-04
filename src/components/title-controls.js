/**
 * Optional section title with a "view all" link.
 */
import { PanelBody, TextControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

/**
 * @param {Object}                  props               Props.
 * @param {Object}                  props.attributes    Attributes.
 * @param {(attrs: Object) => void} props.setAttributes Setter.
 * @param {boolean}                 props.showLink      Show link fields.
 * @param {string}                  props.help          Help under the title field.
 */
export default function TitleControls( {
	attributes,
	setAttributes,
	showLink = true,
	help,
} ) {
	return (
		<PanelBody
			title={ __( 'Section title', 'advercio-news-blocks' ) }
			initialOpen={ false }
		>
			<TextControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ __( 'Title', 'advercio-news-blocks' ) }
				help={
					help ||
					__( 'Leave empty for no title.', 'advercio-news-blocks' )
				}
				value={ attributes.title }
				onChange={ ( value ) => setAttributes( { title: value } ) }
			/>
			{ showLink && (
				<>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						type="url"
						label={ __(
							'"View all" link',
							'advercio-news-blocks'
						) }
						value={ attributes.viewAllUrl }
						onChange={ ( value ) =>
							setAttributes( { viewAllUrl: value } )
						}
					/>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'"View all" text',
							'advercio-news-blocks'
						) }
						placeholder={ __( 'View all', 'advercio-news-blocks' ) }
						value={ attributes.viewAllText }
						onChange={ ( value ) =>
							setAttributes( { viewAllText: value } )
						}
					/>
				</>
			) }
		</PanelBody>
	);
}

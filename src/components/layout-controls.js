/**
 * Columns, image ratio, image size and headline size.
 */
import { SelectControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

const siteDefault = () => ( {
	value: 0,
	label: __( 'Site default', 'advercio-news-blocks' ),
} );

const range = ( from, to ) =>
	Array.from( { length: to - from + 1 }, ( _, i ) => ( {
		value: from + i,
		label: String( from + i ),
	} ) );

/**
 * @param {Object}                  props               Props.
 * @param {Object}                  props.attributes    Attributes.
 * @param {(attrs: Object) => void} props.setAttributes Setter.
 * @param {number}                  props.min           Min desktop columns.
 * @param {number}                  props.max           Max desktop columns.
 */
export function ColumnControls( {
	attributes,
	setAttributes,
	min = 1,
	max = 4,
} ) {
	const num = ( value ) => parseInt( value, 10 ) || 0;
	return (
		<>
			<SelectControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ __( 'Columns (desktop)', 'advercio-news-blocks' ) }
				value={ attributes.columns }
				options={ [ siteDefault(), ...range( min, max ) ] }
				onChange={ ( value ) =>
					setAttributes( { columns: num( value ) } )
				}
			/>
			<SelectControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ __( 'Columns (tablet)', 'advercio-news-blocks' ) }
				value={ attributes.columnsTablet }
				options={ [ siteDefault(), ...range( 1, 4 ) ] }
				onChange={ ( value ) =>
					setAttributes( { columnsTablet: num( value ) } )
				}
			/>
			<SelectControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ __( 'Columns (mobile)', 'advercio-news-blocks' ) }
				value={ attributes.columnsMobile }
				options={ [ siteDefault(), ...range( 1, 2 ) ] }
				onChange={ ( value ) =>
					setAttributes( { columnsMobile: num( value ) } )
				}
				help={ __(
					'Columns follow the width of the block, so a block in a narrow sidebar uses the tablet or mobile value.',
					'advercio-news-blocks'
				) }
			/>
		</>
	);
}

/**
 * @param {Object}                  props               Props.
 * @param {Object}                  props.attributes    Attributes.
 * @param {(attrs: Object) => void} props.setAttributes Setter.
 */
export function ImageControls( { attributes, setAttributes } ) {
	return (
		<>
			<SelectControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ __( 'Image aspect ratio', 'advercio-news-blocks' ) }
				value={ attributes.imageAspectRatio }
				options={ [
					{
						value: 'default',
						label: __( 'Site default', 'advercio-news-blocks' ),
					},
					{ value: '16/9', label: '16:9' },
					{ value: '4/3', label: '4:3' },
					{ value: '3/2', label: '3:2' },
					{ value: '1/1', label: '1:1' },
					{ value: '3/4', label: '3:4' },
					{ value: '21/9', label: '21:9' },
					{
						value: 'auto',
						label: __( 'Original', 'advercio-news-blocks' ),
					},
				] }
				onChange={ ( value ) =>
					setAttributes( { imageAspectRatio: value } )
				}
			/>
			<SelectControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ __( 'Image size', 'advercio-news-blocks' ) }
				help={ __(
					'Browsers still pick the best file from the responsive sizes.',
					'advercio-news-blocks'
				) }
				value={ attributes.imageSize }
				options={ [
					{
						value: 'thumbnail',
						label: __( 'Thumbnail', 'advercio-news-blocks' ),
					},
					{
						value: 'medium',
						label: __( 'Medium', 'advercio-news-blocks' ),
					},
					{
						value: 'medium_large',
						label: __( 'Medium large', 'advercio-news-blocks' ),
					},
					{
						value: 'large',
						label: __( 'Large', 'advercio-news-blocks' ),
					},
					{
						value: 'full',
						label: __( 'Full size', 'advercio-news-blocks' ),
					},
				] }
				onChange={ ( value ) => setAttributes( { imageSize: value } ) }
			/>
		</>
	);
}

/**
 * @param {Object}                  props               Props.
 * @param {Object}                  props.attributes    Attributes.
 * @param {(attrs: Object) => void} props.setAttributes Setter.
 */
export function HeadlineSizeControl( { attributes, setAttributes } ) {
	return (
		<SelectControl
			__next40pxDefaultSize
			__nextHasNoMarginBottom
			label={ __( 'Headline size', 'advercio-news-blocks' ) }
			value={ attributes.headlineSize }
			options={ [
				{
					value: 'small',
					label: __( 'Small', 'advercio-news-blocks' ),
				},
				{
					value: 'medium',
					label: __( 'Medium', 'advercio-news-blocks' ),
				},
				{
					value: 'large',
					label: __( 'Large', 'advercio-news-blocks' ),
				},
				{
					value: 'xlarge',
					label: __( 'Extra large', 'advercio-news-blocks' ),
				},
			] }
			onChange={ ( value ) => setAttributes( { headlineSize: value } ) }
		/>
	);
}

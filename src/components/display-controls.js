/**
 * Visibility of card elements (image, excerpt, date, author, category, label).
 */
import { PanelBody, RangeControl, ToggleControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import { getEditorData } from '../utils/editor-data';

const TOGGLES = [
	[ 'showImage', () => __( 'Image', 'advercio-news-blocks' ) ],
	[ 'showCategory', () => __( 'Category', 'advercio-news-blocks' ) ],
	[
		'showLabel',
		() =>
			__(
				'Editorial label (Advercio News Core)',
				'advercio-news-blocks'
			),
	],
	[ 'showExcerpt', () => __( 'Excerpt', 'advercio-news-blocks' ) ],
	[ 'showDate', () => __( 'Date', 'advercio-news-blocks' ) ],
	[ 'showAuthor', () => __( 'Author / reporter', 'advercio-news-blocks' ) ],
];

/**
 * @param {Object}                  props               Props.
 * @param {Object}                  props.attributes    Attributes.
 * @param {(attrs: Object) => void} props.setAttributes Setter.
 * @param {string[]}                props.exclude       Toggles to hide.
 */
export default function DisplayControls( {
	attributes,
	setAttributes,
	exclude = [],
} ) {
	const { useGlobalDisplay, excerptLength } = attributes;
	const { display } = getEditorData();

	return (
		<PanelBody
			title={ __( 'Display', 'advercio-news-blocks' ) }
			initialOpen={ false }
		>
			<ToggleControl
				__nextHasNoMarginBottom
				label={ __(
					'Use site-wide display settings',
					'advercio-news-blocks'
				) }
				help={ __(
					'Settings → Advercio News Blocks controls these for every block.',
					'advercio-news-blocks'
				) }
				checked={ !! useGlobalDisplay }
				onChange={ ( value ) => {
					const changes = { useGlobalDisplay: value };
					if ( ! value ) {
						// Start from the current site-wide values.
						TOGGLES.forEach( ( [ key ] ) => {
							if ( typeof display[ key ] === 'boolean' ) {
								changes[ key ] = display[ key ];
							}
						} );
						if ( display.excerptLength ) {
							changes.excerptLength = display.excerptLength;
						}
					}
					setAttributes( changes );
				} }
			/>
			{ ! useGlobalDisplay && (
				<>
					{ TOGGLES.filter(
						( [ key ] ) => ! exclude.includes( key )
					).map( ( [ key, label ] ) => (
						<ToggleControl
							__nextHasNoMarginBottom
							key={ key }
							label={ label() }
							checked={ !! attributes[ key ] }
							onChange={ ( value ) =>
								setAttributes( { [ key ]: value } )
							}
						/>
					) ) }
					{ ! exclude.includes( 'showExcerpt' ) &&
						attributes.showExcerpt && (
							<RangeControl
								__next40pxDefaultSize
								__nextHasNoMarginBottom
								label={ __(
									'Excerpt length (words)',
									'advercio-news-blocks'
								) }
								value={ excerptLength }
								min={ 5 }
								max={ 80 }
								onChange={ ( value ) =>
									setAttributes( {
										excerptLength: value || 22,
									} )
								}
							/>
						) }
				</>
			) }
		</PanelBody>
	);
}

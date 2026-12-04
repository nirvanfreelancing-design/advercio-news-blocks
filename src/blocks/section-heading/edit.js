import {
	AlignmentControl,
	BlockControls,
	InspectorControls,
	RichText,
	useBlockProps,
} from '@wordpress/block-editor';
import { PanelBody, SelectControl, TextControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import { ColorControls } from '../../components';
import { ICONS } from './icons';

const ICON_LABELS = () => ( {
	none: __( 'No icon', 'advercio-news-blocks' ),
	news: __( 'Newspaper', 'advercio-news-blocks' ),
	flame: __( 'Flame (trending)', 'advercio-news-blocks' ),
	video: __( 'Video', 'advercio-news-blocks' ),
	camera: __( 'Camera', 'advercio-news-blocks' ),
	star: __( 'Star', 'advercio-news-blocks' ),
	megaphone: __( 'Megaphone', 'advercio-news-blocks' ),
	flag: __( 'Flag', 'advercio-news-blocks' ),
	globe: __( 'Globe', 'advercio-news-blocks' ),
} );

/**
 * Editable preview with the same markup and classes as the PHP renderer.
 *
 * @param {Object}                  props               Props.
 * @param {Object}                  props.attributes    Attributes.
 * @param {(attrs: Object) => void} props.setAttributes Setter.
 */
export default function Edit( { attributes, setAttributes } ) {
	const {
		title,
		subtitle,
		level,
		accentStyle,
		icon,
		textAlign,
		accentColor,
		titleColor,
		subtitleColor,
		viewAllUrl,
		viewAllText,
	} = attributes;

	const style = {};
	if ( accentColor ) {
		style[ '--anb-heading-accent' ] = accentColor;
	}
	if ( titleColor ) {
		style[ '--anb-heading-color' ] = titleColor;
	}
	if ( subtitleColor ) {
		style[ '--anb-subheading-color' ] = subtitleColor;
	}

	const blockProps = useBlockProps( {
		className: `anb-block anb-section-heading anb-accent-${ accentStyle } anb-text-${ textAlign }`,
		style,
	} );
	const TagName = level;
	const labels = ICON_LABELS();

	return (
		<div { ...blockProps }>
			<BlockControls group="block">
				<AlignmentControl
					value={ textAlign }
					onChange={ ( value ) =>
						setAttributes( { textAlign: value || 'left' } )
					}
				/>
			</BlockControls>
			<InspectorControls>
				<PanelBody title={ __( 'Heading', 'advercio-news-blocks' ) }>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Heading level', 'advercio-news-blocks' ) }
						value={ level }
						options={ [
							{ value: 'h2', label: 'H2' },
							{ value: 'h3', label: 'H3' },
							{ value: 'h4', label: 'H4' },
						] }
						onChange={ ( value ) =>
							setAttributes( { level: value } )
						}
					/>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Accent line', 'advercio-news-blocks' ) }
						value={ accentStyle }
						options={ [
							{
								value: 'bar',
								label: __(
									'Short bar under the title',
									'advercio-news-blocks'
								),
							},
							{
								value: 'underline',
								label: __(
									'Full-width underline',
									'advercio-news-blocks'
								),
							},
							{
								value: 'left',
								label: __(
									'Bar on the left',
									'advercio-news-blocks'
								),
							},
							{
								value: 'none',
								label: __( 'None', 'advercio-news-blocks' ),
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { accentStyle: value } )
						}
					/>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Icon', 'advercio-news-blocks' ) }
						value={ icon }
						options={ Object.keys( labels ).map( ( key ) => ( {
							value: key,
							label: labels[ key ],
						} ) ) }
						onChange={ ( value ) =>
							setAttributes( { icon: value } )
						}
					/>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						type="url"
						label={ __(
							'"View all" link',
							'advercio-news-blocks'
						) }
						value={ viewAllUrl }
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
						value={ viewAllText }
						onChange={ ( value ) =>
							setAttributes( { viewAllText: value } )
						}
					/>
				</PanelBody>
				<ColorControls
					attributes={ attributes }
					setAttributes={ setAttributes }
					colors={ [
						[
							'accentColor',
							__(
								'Accent line and icon',
								'advercio-news-blocks'
							),
						],
						[ 'titleColor', __( 'Title', 'advercio-news-blocks' ) ],
						[
							'subtitleColor',
							__( 'Subtitle', 'advercio-news-blocks' ),
						],
					] }
				/>
			</InspectorControls>
			<div className="anb-heading__main">
				<TagName className="anb-heading__title">
					{ icon !== 'none' && ICONS[ icon ] && (
						<svg
							className="anb-heading__icon"
							viewBox="0 0 24 24"
							width="24"
							height="24"
							aria-hidden="true"
							focusable="false"
						>
							<path fill="currentColor" d={ ICONS[ icon ] } />
						</svg>
					) }
					<RichText
						tagName="span"
						value={ title }
						allowedFormats={ [] }
						disableLineBreaks
						placeholder={ __(
							'Section title',
							'advercio-news-blocks'
						) }
						onChange={ ( value ) =>
							setAttributes( { title: value } )
						}
					/>
				</TagName>
				<RichText
					tagName="p"
					className="anb-heading__subtitle"
					value={ subtitle }
					allowedFormats={ [] }
					disableLineBreaks
					placeholder={ __(
						'Subtitle (optional)',
						'advercio-news-blocks'
					) }
					onChange={ ( value ) =>
						setAttributes( { subtitle: value } )
					}
				/>
			</div>
			{ viewAllUrl && (
				<span className="anb-heading__link">
					{ viewAllText || __( 'View all', 'advercio-news-blocks' ) }
					<span aria-hidden="true"> ›</span>
				</span>
			) }
		</div>
	);
}

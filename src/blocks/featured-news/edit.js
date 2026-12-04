import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	PanelBody,
	RangeControl,
	SelectControl,
	ToggleControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import {
	ColorControls,
	CoreNotice,
	DisplayControls,
	HeadlineSizeControl,
	ImageControls,
	PostPicker,
	ServerPreview,
	TermSelector,
} from '../../components';
import { featuredIcon } from '../../utils/icons';

export default function Edit( { attributes, setAttributes } ) {
	const { source, postsToShow, categories, selectedPosts, layout } =
		attributes;

	return (
		<div { ...useBlockProps() }>
			<InspectorControls>
				<PanelBody title={ __( 'Articles', 'advercio-news-blocks' ) }>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Source', 'advercio-news-blocks' ) }
						value={ source }
						options={ [
							{
								value: 'core',
								label: __(
									'Featured list from Advercio News Core',
									'advercio-news-blocks'
								),
							},
							{
								value: 'manual',
								label: __(
									'Hand-picked articles',
									'advercio-news-blocks'
								),
							},
							{
								value: 'sticky',
								label: __(
									'Sticky posts',
									'advercio-news-blocks'
								),
							},
							{
								value: 'latest',
								label: __(
									'Latest articles',
									'advercio-news-blocks'
								),
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { source: value } )
						}
					/>
					{ source === 'core' && (
						<CoreNotice feature="featured">
							{ __(
								'Advercio News Core is not active, so sticky posts (or the latest articles) are shown instead.',
								'advercio-news-blocks'
							) }
						</CoreNotice>
					) }
					{ source === 'manual' ? (
						<PostPicker
							value={ selectedPosts }
							max={ 12 }
							onChange={ ( ids ) =>
								setAttributes( { selectedPosts: ids } )
							}
						/>
					) : (
						<TermSelector
							taxonomy="category"
							label={ __(
								'Limit to a category (optional)',
								'advercio-news-blocks'
							) }
							value={ categories }
							max={ 1 }
							onChange={ ( ids ) =>
								setAttributes( { categories: ids } )
							}
						/>
					) }
					<RangeControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Number of slides',
							'advercio-news-blocks'
						) }
						value={ postsToShow }
						min={ 1 }
						max={ 12 }
						onChange={ ( value ) =>
							setAttributes( { postsToShow: value || 1 } )
						}
					/>
				</PanelBody>
				<PanelBody title={ __( 'Slider', 'advercio-news-blocks' ) }>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Layout', 'advercio-news-blocks' ) }
						value={ layout }
						options={ [
							{
								value: 'overlay',
								label: __(
									'Text over the image',
									'advercio-news-blocks'
								),
							},
							{
								value: 'split',
								label: __(
									'Image beside the text',
									'advercio-news-blocks'
								),
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { layout: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Navigation arrows',
							'advercio-news-blocks'
						) }
						checked={ attributes.showArrows }
						onChange={ ( value ) =>
							setAttributes( { showArrows: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Slide indicators',
							'advercio-news-blocks'
						) }
						checked={ attributes.showDots }
						onChange={ ( value ) =>
							setAttributes( { showDots: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Autoplay', 'advercio-news-blocks' ) }
						help={ __(
							'Pauses on hover and focus, has a pause button, and is off for visitors who prefer reduced motion.',
							'advercio-news-blocks'
						) }
						checked={ attributes.autoplay }
						onChange={ ( value ) =>
							setAttributes( { autoplay: value } )
						}
					/>
					{ attributes.autoplay && (
						<RangeControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __(
								'Seconds per slide',
								'advercio-news-blocks'
							) }
							value={ attributes.autoplayInterval }
							min={ 3 }
							max={ 20 }
							onChange={ ( value ) =>
								setAttributes( {
									autoplayInterval: value || 6,
								} )
							}
						/>
					) }
					<ImageControls
						attributes={ attributes }
						setAttributes={ setAttributes }
					/>
					<HeadlineSizeControl
						attributes={ attributes }
						setAttributes={ setAttributes }
					/>
				</PanelBody>
				<DisplayControls
					attributes={ attributes }
					setAttributes={ setAttributes }
				/>
				<ColorControls
					attributes={ attributes }
					setAttributes={ setAttributes }
					colors={ [
						[
							'overlayColor',
							__(
								'Overlay / panel colour',
								'advercio-news-blocks'
							),
						],
					] }
				/>
			</InspectorControls>
			<ServerPreview
				block="advercio-news-blocks/featured-news"
				attributes={ attributes }
				label={ __( 'Advercio Featured News', 'advercio-news-blocks' ) }
				icon={ featuredIcon }
			/>
		</div>
	);
}

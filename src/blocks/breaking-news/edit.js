import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	PanelBody,
	RangeControl,
	SelectControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import {
	ColorControls,
	CoreNotice,
	PostPicker,
	ServerPreview,
	TermSelector,
} from '../../components';
import { breakingIcon } from '../../utils/icons';
import { getEditorData } from '../../utils/editor-data';

export default function Edit( { attributes, setAttributes } ) {
	const { source, postsToShow, categories, selectedPosts, label, mode } =
		attributes;
	const { core } = getEditorData();

	return (
		<div { ...useBlockProps() }>
			<InspectorControls>
				<PanelBody title={ __( 'Headlines', 'advercio-news-blocks' ) }>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Source', 'advercio-news-blocks' ) }
						value={ source }
						options={ [
							{
								value: 'core',
								label: __(
									'Breaking news from Advercio News Core',
									'advercio-news-blocks'
								),
							},
							{
								value: 'posts',
								label: __(
									'Latest articles (optionally from categories)',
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
						] }
						onChange={ ( value ) =>
							setAttributes( { source: value } )
						}
					/>
					{ source === 'core' && (
						<CoreNotice feature="breaking">
							{ __(
								'Advercio News Core is not active, so the ticker shows the latest articles instead.',
								'advercio-news-blocks'
							) }
						</CoreNotice>
					) }
					{ source === 'core' && core.breaking && (
						<p className="description">
							{ __(
								'Headlines, order and schedules are managed in Advercio News → Breaking News.',
								'advercio-news-blocks'
							) }
						</p>
					) }
					{ source === 'posts' && (
						<TermSelector
							taxonomy="category"
							label={ __(
								'Categories (optional)',
								'advercio-news-blocks'
							) }
							value={ categories }
							onChange={ ( ids ) =>
								setAttributes( { categories: ids } )
							}
						/>
					) }
					{ source === 'manual' && (
						<PostPicker
							value={ selectedPosts }
							max={ 30 }
							onChange={ ( ids ) =>
								setAttributes( { selectedPosts: ids } )
							}
						/>
					) }
					{ source !== 'manual' && (
						<RangeControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __(
								'Maximum headlines',
								'advercio-news-blocks'
							) }
							value={ postsToShow }
							min={ 1 }
							max={ 30 }
							onChange={ ( value ) =>
								setAttributes( { postsToShow: value || 1 } )
							}
						/>
					) }
				</PanelBody>
				<PanelBody title={ __( 'Ticker', 'advercio-news-blocks' ) }>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Label', 'advercio-news-blocks' ) }
						placeholder={ __(
							'Breaking News',
							'advercio-news-blocks'
						) }
						value={ label }
						onChange={ ( value ) =>
							setAttributes( { label: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Show the pulse icon',
							'advercio-news-blocks'
						) }
						checked={ attributes.showLabelIcon }
						onChange={ ( value ) =>
							setAttributes( { showLabelIcon: value } )
						}
					/>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Mode', 'advercio-news-blocks' ) }
						value={ mode }
						options={ [
							{
								value: 'scroll',
								label: __(
									'Scrolling',
									'advercio-news-blocks'
								),
							},
							{
								value: 'static',
								label: __(
									'Static (one headline at a time)',
									'advercio-news-blocks'
								),
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { mode: value } )
						}
					/>
					{ mode === 'scroll' ? (
						<RangeControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __(
								'Speed (pixels per second)',
								'advercio-news-blocks'
							) }
							value={ attributes.speed }
							min={ 10 }
							max={ 300 }
							onChange={ ( value ) =>
								setAttributes( { speed: value || 50 } )
							}
						/>
					) : (
						<RangeControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __(
								'Seconds per headline',
								'advercio-news-blocks'
							) }
							value={ attributes.interval }
							min={ 2 }
							max={ 60 }
							onChange={ ( value ) =>
								setAttributes( { interval: value || 5 } )
							}
						/>
					) }
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Pause on hover', 'advercio-news-blocks' ) }
						help={ __(
							'A pause button is always shown, and visitors who prefer reduced motion never get animation.',
							'advercio-news-blocks'
						) }
						checked={ attributes.pauseOnHover }
						onChange={ ( value ) =>
							setAttributes( { pauseOnHover: value } )
						}
					/>
				</PanelBody>
				<ColorControls
					attributes={ attributes }
					setAttributes={ setAttributes }
					colors={ [
						[
							'tickerBackground',
							__( 'Background', 'advercio-news-blocks' ),
						],
						[ 'tickerText', __( 'Text', 'advercio-news-blocks' ) ],
						[
							'labelBackground',
							__( 'Label background', 'advercio-news-blocks' ),
						],
						[
							'labelText',
							__( 'Label text', 'advercio-news-blocks' ),
						],
					] }
				/>
			</InspectorControls>
			<ServerPreview
				block="advercio-news-blocks/breaking-news"
				attributes={ attributes }
				label={ __( 'Advercio Breaking News', 'advercio-news-blocks' ) }
				icon={ breakingIcon }
			/>
		</div>
	);
}

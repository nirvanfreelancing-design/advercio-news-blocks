import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	PanelBody,
	RangeControl,
	SelectControl,
	ToggleControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import {
	ColumnControls,
	CoreNotice,
	DisplayControls,
	HeadlineSizeControl,
	ImageControls,
	ServerPreview,
	TermSelector,
	TitleControls,
} from '../../components';
import { trendingIcon } from '../../utils/icons';

export default function Edit( { attributes, setAttributes } ) {
	const { period, layout, category } = attributes;

	return (
		<div { ...useBlockProps() }>
			<InspectorControls>
				<PanelBody title={ __( 'Ranking', 'advercio-news-blocks' ) }>
					<CoreNotice feature="trending">
						{ __(
							'Advercio News Core is not active, so there are no view counts. The fallback below is used instead.',
							'advercio-news-blocks'
						) }
					</CoreNotice>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Period', 'advercio-news-blocks' ) }
						value={ period }
						options={ [
							{
								value: 'day',
								label: __( 'Today', 'advercio-news-blocks' ),
							},
							{
								value: 'week',
								label: __(
									'Last 7 days',
									'advercio-news-blocks'
								),
							},
							{
								value: 'month',
								label: __(
									'Last 30 days',
									'advercio-news-blocks'
								),
							},
							{
								value: 'all',
								label: __( 'All time', 'advercio-news-blocks' ),
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { period: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Let visitors switch period (tabs)',
							'advercio-news-blocks'
						) }
						help={ __(
							'The period above is selected first.',
							'advercio-news-blocks'
						) }
						checked={ attributes.showTabs }
						onChange={ ( value ) =>
							setAttributes( { showTabs: value } )
						}
					/>
					<RangeControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Number of articles',
							'advercio-news-blocks'
						) }
						value={ attributes.postsToShow }
						min={ 1 }
						max={ 20 }
						onChange={ ( value ) =>
							setAttributes( { postsToShow: value || 1 } )
						}
					/>
					<TermSelector
						taxonomy="category"
						label={ __(
							'Limit to a category (optional)',
							'advercio-news-blocks'
						) }
						value={ category ? [ category ] : [] }
						max={ 1 }
						onChange={ ( ids ) =>
							setAttributes( { category: ids[ 0 ] || 0 } )
						}
					/>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Without Advercio News Core',
							'advercio-news-blocks'
						) }
						value={ attributes.fallback }
						options={ [
							{
								value: 'comments',
								label: __(
									'Show the most-commented articles of the period',
									'advercio-news-blocks'
								),
							},
							{
								value: 'none',
								label: __(
									'Show nothing',
									'advercio-news-blocks'
								),
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { fallback: value } )
						}
					/>
				</PanelBody>
				<PanelBody title={ __( 'Layout', 'advercio-news-blocks' ) }>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Layout', 'advercio-news-blocks' ) }
						value={ layout }
						options={ [
							{
								value: 'numbered',
								label: __(
									'Numbered list',
									'advercio-news-blocks'
								),
							},
							{
								value: 'list',
								label: __(
									'List with images',
									'advercio-news-blocks'
								),
							},
							{
								value: 'grid',
								label: __( 'Grid', 'advercio-news-blocks' ),
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { layout: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Ranking numbers',
							'advercio-news-blocks'
						) }
						checked={ attributes.showRank }
						onChange={ ( value ) =>
							setAttributes( { showRank: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'View counts', 'advercio-news-blocks' ) }
						checked={ attributes.showViews }
						onChange={ ( value ) =>
							setAttributes( { showViews: value } )
						}
					/>
					{ layout === 'grid' && (
						<ColumnControls
							attributes={ attributes }
							setAttributes={ setAttributes }
							max={ 4 }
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
				<TitleControls
					attributes={ attributes }
					setAttributes={ setAttributes }
				/>
				<DisplayControls
					attributes={ attributes }
					setAttributes={ setAttributes }
				/>
			</InspectorControls>
			<ServerPreview
				block="advercio-news-blocks/trending-news"
				attributes={ attributes }
				label={ __( 'Advercio Trending News', 'advercio-news-blocks' ) }
				icon={ trendingIcon }
			/>
		</div>
	);
}

import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	PanelBody,
	RangeControl,
	SelectControl,
	TextControl,
	ToggleControl,
	Placeholder,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import {
	ColorControls,
	ColumnControls,
	DisplayControls,
	HeadlineSizeControl,
	ImageControls,
	ServerPreview,
	TermSelector,
} from '../../components';
import { categoryIcon } from '../../utils/icons';

export default function Edit( { attributes, setAttributes } ) {
	const { category, layout } = attributes;
	const categoryPicker = (
		<TermSelector
			taxonomy="category"
			label={ __( 'Category', 'advercio-news-blocks' ) }
			value={ category ? [ category ] : [] }
			max={ 1 }
			onChange={ ( ids ) => setAttributes( { category: ids[ 0 ] || 0 } ) }
		/>
	);

	return (
		<div { ...useBlockProps() }>
			<InspectorControls>
				<PanelBody title={ __( 'Category', 'advercio-news-blocks' ) }>
					{ categoryPicker }
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Include sub-categories',
							'advercio-news-blocks'
						) }
						checked={ attributes.includeChildren }
						onChange={ ( value ) =>
							setAttributes( { includeChildren: value } )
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
						max={ 24 }
						onChange={ ( value ) =>
							setAttributes( { postsToShow: value || 1 } )
						}
					/>
					<RangeControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Skip the first N articles',
							'advercio-news-blocks'
						) }
						value={ attributes.offset }
						min={ 0 }
						max={ 50 }
						onChange={ ( value ) =>
							setAttributes( { offset: value || 0 } )
						}
					/>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Order by', 'advercio-news-blocks' ) }
						value={ attributes.orderBy }
						options={ [
							{
								value: 'date',
								label: __(
									'Publish date',
									'advercio-news-blocks'
								),
							},
							{
								value: 'modified',
								label: __(
									'Last updated',
									'advercio-news-blocks'
								),
							},
							{
								value: 'comment_count',
								label: __(
									'Comment count',
									'advercio-news-blocks'
								),
							},
							{
								value: 'title',
								label: __( 'Title', 'advercio-news-blocks' ),
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { orderBy: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Skip articles shown by earlier Advercio blocks',
							'advercio-news-blocks'
						) }
						checked={ attributes.excludeDisplayed }
						onChange={ ( value ) =>
							setAttributes( { excludeDisplayed: value } )
						}
					/>
				</PanelBody>
				<PanelBody title={ __( 'Section', 'advercio-news-blocks' ) }>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Show category title',
							'advercio-news-blocks'
						) }
						checked={ attributes.showTitle }
						onChange={ ( value ) =>
							setAttributes( { showTitle: value } )
						}
					/>
					{ attributes.showTitle && (
						<TextControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __(
								'Custom title (optional)',
								'advercio-news-blocks'
							) }
							value={ attributes.customTitle }
							onChange={ ( value ) =>
								setAttributes( { customTitle: value } )
							}
						/>
					) }
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Show category description',
							'advercio-news-blocks'
						) }
						checked={ attributes.showDescription }
						onChange={ ( value ) =>
							setAttributes( { showDescription: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'"View all" link to the category',
							'advercio-news-blocks'
						) }
						checked={ attributes.showViewAll }
						onChange={ ( value ) =>
							setAttributes( { showViewAll: value } )
						}
					/>
					{ attributes.showViewAll && (
						<TextControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __( 'Link text', 'advercio-news-blocks' ) }
							placeholder={ __(
								'View all',
								'advercio-news-blocks'
							) }
							value={ attributes.viewAllText }
							onChange={ ( value ) =>
								setAttributes( { viewAllText: value } )
							}
						/>
					) }
				</PanelBody>
				<PanelBody
					title={ __( 'Layout', 'advercio-news-blocks' ) }
					initialOpen={ false }
				>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Layout', 'advercio-news-blocks' ) }
						value={ layout }
						options={ [
							{
								value: 'lead',
								label: __(
									'Lead article + list',
									'advercio-news-blocks'
								),
							},
							{
								value: 'grid',
								label: __( 'Grid', 'advercio-news-blocks' ),
							},
							{
								value: 'list',
								label: __( 'List', 'advercio-news-blocks' ),
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { layout: value } )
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
				<DisplayControls
					attributes={ attributes }
					setAttributes={ setAttributes }
				/>
				<ColorControls
					attributes={ attributes }
					setAttributes={ setAttributes }
					title={ __( 'Accent colour', 'advercio-news-blocks' ) }
					colors={ [
						[
							'accentColor',
							__( 'Title accent', 'advercio-news-blocks' ),
						],
					] }
				/>
			</InspectorControls>
			{ category ? (
				<ServerPreview
					block="advercio-news-blocks/category-news"
					attributes={ attributes }
					label={ __(
						'Advercio Category News',
						'advercio-news-blocks'
					) }
					icon={ categoryIcon }
				/>
			) : (
				<Placeholder
					icon={ categoryIcon }
					label={ __(
						'Advercio Category News',
						'advercio-news-blocks'
					) }
					instructions={ __(
						'Choose the category for this section.',
						'advercio-news-blocks'
					) }
				>
					<div className="anb-placeholder-field">
						{ categoryPicker }
					</div>
				</Placeholder>
			) }
		</div>
	);
}

import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, SelectControl, ToggleControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import {
	DisplayControls,
	HeadlineSizeControl,
	ImageControls,
	PostPicker,
	QueryControls,
	ServerPreview,
	TitleControls,
} from '../../components';
import { gridIcon } from '../../utils/icons';

export default function Edit( { attributes, setAttributes } ) {
	const { source } = attributes;
	const num = ( value ) => parseInt( value, 10 ) || 0;

	return (
		<div { ...useBlockProps() }>
			<InspectorControls>
				<QueryControls
					attributes={ attributes }
					setAttributes={ setAttributes }
					maxPosts={ 24 }
					showCategories={ source === 'query' }
					showTags={ source === 'query' }
					showOrder={ source === 'query' }
					showOffset={ source === 'query' }
				>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Source', 'advercio-news-blocks' ) }
						value={ source }
						options={ [
							{
								value: 'query',
								label: __(
									'Latest articles (filters below)',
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
					{ source === 'manual' && (
						<PostPicker
							value={ attributes.selectedPosts }
							max={ 24 }
							onChange={ ( ids ) =>
								setAttributes( { selectedPosts: ids } )
							}
						/>
					) }
				</QueryControls>
				<PanelBody title={ __( 'Grid', 'advercio-news-blocks' ) }>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Columns (desktop)',
							'advercio-news-blocks'
						) }
						value={ attributes.columns }
						options={ [
							{
								value: 2,
								label: __(
									'Two columns',
									'advercio-news-blocks'
								),
							},
							{
								value: 3,
								label: __(
									'Three columns',
									'advercio-news-blocks'
								),
							},
							{
								value: 4,
								label: __(
									'Four columns',
									'advercio-news-blocks'
								),
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { columns: num( value ) } )
						}
					/>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Columns (tablet)',
							'advercio-news-blocks'
						) }
						value={ attributes.columnsTablet }
						options={ [
							{
								value: 0,
								label: __(
									'Site default',
									'advercio-news-blocks'
								),
							},
							{ value: 1, label: '1' },
							{ value: 2, label: '2' },
							{ value: 3, label: '3' },
						] }
						onChange={ ( value ) =>
							setAttributes( { columnsTablet: num( value ) } )
						}
					/>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Columns (mobile)',
							'advercio-news-blocks'
						) }
						value={ attributes.columnsMobile }
						options={ [
							{
								value: 0,
								label: __(
									'Site default',
									'advercio-news-blocks'
								),
							},
							{ value: 1, label: '1' },
							{ value: 2, label: '2' },
						] }
						onChange={ ( value ) =>
							setAttributes( { columnsMobile: num( value ) } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Large featured first article',
							'advercio-news-blocks'
						) }
						checked={ attributes.featuredFirst }
						onChange={ ( value ) =>
							setAttributes( { featuredFirst: value } )
						}
					/>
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
				block="advercio-news-blocks/news-grid"
				attributes={ attributes }
				label={ __( 'Advercio News Grid', 'advercio-news-blocks' ) }
				icon={ gridIcon }
			/>
		</div>
	);
}

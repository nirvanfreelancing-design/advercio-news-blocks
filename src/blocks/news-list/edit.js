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
import { listIcon } from '../../utils/icons';

export default function Edit( { attributes, setAttributes } ) {
	const { source } = attributes;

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
				<PanelBody title={ __( 'Rows', 'advercio-news-blocks' ) }>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Image position', 'advercio-news-blocks' ) }
						value={ attributes.imagePosition }
						options={ [
							{
								value: 'left',
								label: __( 'Left', 'advercio-news-blocks' ),
							},
							{
								value: 'right',
								label: __( 'Right', 'advercio-news-blocks' ),
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { imagePosition: value } )
						}
					/>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Image width', 'advercio-news-blocks' ) }
						value={ attributes.imageWidth }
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
						] }
						onChange={ ( value ) =>
							setAttributes( { imageWidth: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Compact rows', 'advercio-news-blocks' ) }
						checked={ attributes.compact }
						onChange={ ( value ) =>
							setAttributes( { compact: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Dividers between rows',
							'advercio-news-blocks'
						) }
						checked={ attributes.dividers }
						onChange={ ( value ) =>
							setAttributes( { dividers: value } )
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
				block="advercio-news-blocks/news-list"
				attributes={ attributes }
				label={ __( 'Advercio News List', 'advercio-news-blocks' ) }
				icon={ listIcon }
			/>
		</div>
	);
}

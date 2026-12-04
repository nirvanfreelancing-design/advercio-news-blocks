import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { useEffect } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import {
	ColumnControls,
	DisplayControls,
	HeadlineSizeControl,
	ImageControls,
	QueryControls,
	ServerPreview,
	TitleControls,
} from '../../components';
import { latestIcon } from '../../utils/icons';

export default function Edit( { attributes, setAttributes, clientId } ) {
	const { layout, pagination, queryId, categories } = attributes;

	// Another Latest News block with the same id (a duplicated or copied block)
	// that comes before this one in the post.
	const isDuplicateId = useSelect(
		( select ) => {
			if ( ! queryId ) {
				return false;
			}
			const editor = select( 'core/block-editor' );
			const ids = editor.getClientIdsWithDescendants();
			const first = ids.find( ( id ) => {
				const block = editor.getBlock( id );
				return (
					block?.name === 'advercio-news-blocks/latest-news' &&
					block.attributes.queryId === queryId
				);
			} );
			return !! first && first !== clientId;
		},
		[ queryId, clientId ]
	);

	// Each block instance needs its own page parameter (?anb-page-<id>=2).
	useEffect( () => {
		if ( ! queryId || isDuplicateId ) {
			setAttributes( {
				queryId: Math.floor( Math.random() * 899999 ) + 100000,
			} );
		}
	}, [ queryId, isDuplicateId, setAttributes ] );

	return (
		<div { ...useBlockProps() }>
			<InspectorControls>
				<QueryControls
					attributes={ attributes }
					setAttributes={ setAttributes }
					maxPosts={ 24 }
				/>
				<PanelBody title={ __( 'Layout', 'advercio-news-blocks' ) }>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Layout', 'advercio-news-blocks' ) }
						value={ layout }
						options={ [
							{
								value: 'grid',
								label: __( 'Grid', 'advercio-news-blocks' ),
							},
							{
								value: 'list',
								label: __(
									'List with images',
									'advercio-news-blocks'
								),
							},
							{
								value: 'compact',
								label: __(
									'Compact list',
									'advercio-news-blocks'
								),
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
				<PanelBody
					title={ __(
						'Pagination and filters',
						'advercio-news-blocks'
					) }
					initialOpen={ false }
				>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'More articles', 'advercio-news-blocks' ) }
						value={ pagination }
						options={ [
							{
								value: 'none',
								label: __( 'None', 'advercio-news-blocks' ),
							},
							{
								value: 'numbers',
								label: __(
									'Numbered pages',
									'advercio-news-blocks'
								),
							},
							{
								value: 'loadMore',
								label: __(
									'"Load more" button',
									'advercio-news-blocks'
								),
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { pagination: value } )
						}
					/>
					{ pagination === 'loadMore' && (
						<TextControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __(
								'Button text',
								'advercio-news-blocks'
							) }
							placeholder={ __(
								'Load more',
								'advercio-news-blocks'
							) }
							value={ attributes.loadMoreText }
							onChange={ ( value ) =>
								setAttributes( { loadMoreText: value } )
							}
						/>
					) }
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Category filter tabs',
							'advercio-news-blocks'
						) }
						help={
							categories.length > 1
								? __(
										'Visitors can filter by the categories chosen under Articles.',
										'advercio-news-blocks'
									)
								: __(
										'Choose two or more categories under Articles to show tabs.',
										'advercio-news-blocks'
									)
						}
						checked={ attributes.showFilterTabs }
						onChange={ ( value ) =>
							setAttributes( { showFilterTabs: value } )
						}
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
				block="advercio-news-blocks/latest-news"
				attributes={ attributes }
				label={ __( 'Advercio Latest News', 'advercio-news-blocks' ) }
				icon={ latestIcon }
			/>
		</div>
	);
}

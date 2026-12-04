import {
	InspectorControls,
	MediaUpload,
	MediaUploadCheck,
	useBlockProps,
} from '@wordpress/block-editor';
import {
	Button,
	PanelBody,
	RangeControl,
	SelectControl,
	TextControl,
	TextareaControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import {
	ColorControls,
	ColumnControls,
	CoreNotice,
	DisplayControls,
	HeadlineSizeControl,
	ImageControls,
	PostPicker,
	ServerPreview,
	TermSelector,
} from '../../components';
import { specialIcon } from '../../utils/icons';
import { getEditorData } from '../../utils/editor-data';

export default function Edit( { attributes, setAttributes } ) {
	const { source, layout } = attributes;
	const { labels } = getEditorData();

	return (
		<div { ...useBlockProps() }>
			<InspectorControls>
				<PanelBody title={ __( 'Collection', 'advercio-news-blocks' ) }>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Articles from', 'advercio-news-blocks' ) }
						value={ source }
						options={ [
							{
								value: 'label',
								label: __(
									'An editorial label (Advercio News Core)',
									'advercio-news-blocks'
								),
							},
							{
								value: 'category',
								label: __(
									'Categories',
									'advercio-news-blocks'
								),
							},
							{
								value: 'tag',
								label: __( 'Tags', 'advercio-news-blocks' ),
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
					{ source === 'label' && (
						<>
							<CoreNotice feature="labels">
								{ __(
									'Editorial labels need Advercio News Core. Choose another source.',
									'advercio-news-blocks'
								) }
							</CoreNotice>
							{ labels.length > 0 && (
								<SelectControl
									__next40pxDefaultSize
									__nextHasNoMarginBottom
									label={ __(
										'Editorial label',
										'advercio-news-blocks'
									) }
									value={ attributes.labelTerm }
									options={ [
										{
											value: 0,
											label: __(
												'— Choose —',
												'advercio-news-blocks'
											),
										},
										...labels.map( ( term ) => ( {
											value: term.id,
											label: term.name,
										} ) ),
									] }
									onChange={ ( value ) =>
										setAttributes( {
											labelTerm:
												parseInt( value, 10 ) || 0,
										} )
									}
								/>
							) }
						</>
					) }
					{ source === 'category' && (
						<TermSelector
							taxonomy="category"
							label={ __( 'Categories', 'advercio-news-blocks' ) }
							value={ attributes.categories }
							onChange={ ( ids ) =>
								setAttributes( { categories: ids } )
							}
						/>
					) }
					{ source === 'tag' && (
						<TermSelector
							taxonomy="post_tag"
							label={ __( 'Tags', 'advercio-news-blocks' ) }
							value={ attributes.tags }
							onChange={ ( ids ) =>
								setAttributes( { tags: ids } )
							}
						/>
					) }
					{ source === 'manual' && (
						<PostPicker
							value={ attributes.selectedPosts }
							max={ 24 }
							onChange={ ( ids ) =>
								setAttributes( { selectedPosts: ids } )
							}
						/>
					) }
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
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Special label on every article',
							'advercio-news-blocks'
						) }
						help={ __(
							'For example "विशेष" or "Election 2027". Leave empty for none.',
							'advercio-news-blocks'
						) }
						value={ attributes.specialLabel }
						onChange={ ( value ) =>
							setAttributes( { specialLabel: value } )
						}
					/>
				</PanelBody>
				<PanelBody
					title={ __( 'Campaign banner', 'advercio-news-blocks' ) }
					initialOpen={ false }
				>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Banner title', 'advercio-news-blocks' ) }
						value={ attributes.bannerTitle }
						onChange={ ( value ) =>
							setAttributes( { bannerTitle: value } )
						}
					/>
					<TextareaControl
						__nextHasNoMarginBottom
						label={ __( 'Banner text', 'advercio-news-blocks' ) }
						value={ attributes.bannerSubtitle }
						onChange={ ( value ) =>
							setAttributes( { bannerSubtitle: value } )
						}
					/>
					<MediaUploadCheck>
						<MediaUpload
							allowedTypes={ [ 'image' ] }
							value={ attributes.bannerImageId }
							onSelect={ ( media ) =>
								setAttributes( { bannerImageId: media.id } )
							}
							render={ ( { open } ) => (
								<div className="anb-repeater__row">
									<Button
										variant="secondary"
										onClick={ open }
									>
										{ attributes.bannerImageId
											? __(
													'Replace banner image',
													'advercio-news-blocks'
												)
											: __(
													'Choose banner image',
													'advercio-news-blocks'
												) }
									</Button>
									{ !! attributes.bannerImageId && (
										<Button
											variant="link"
											isDestructive
											onClick={ () =>
												setAttributes( {
													bannerImageId: 0,
												} )
											}
										>
											{ __(
												'Remove',
												'advercio-news-blocks'
											) }
										</Button>
									) }
								</div>
							) }
						/>
					</MediaUploadCheck>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						type="url"
						label={ __( 'Banner link', 'advercio-news-blocks' ) }
						value={ attributes.bannerLink }
						onChange={ ( value ) =>
							setAttributes( { bannerLink: value } )
						}
					/>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Banner link text',
							'advercio-news-blocks'
						) }
						placeholder={ __(
							'Read the full coverage',
							'advercio-news-blocks'
						) }
						value={ attributes.bannerLinkText }
						onChange={ ( value ) =>
							setAttributes( { bannerLinkText: value } )
						}
					/>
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
								value: 'grid',
								label: __( 'Grid', 'advercio-news-blocks' ),
							},
							{
								value: 'lead',
								label: __(
									'Large first article',
									'advercio-news-blocks'
								),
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
					{ layout !== 'list' && (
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
					colors={ [
						[
							'sectionBackground',
							__( 'Section background', 'advercio-news-blocks' ),
						],
						[
							'sectionText',
							__( 'Section text', 'advercio-news-blocks' ),
						],
						[
							'accentColor',
							__(
								'Accent (labels, button)',
								'advercio-news-blocks'
							),
						],
					] }
				/>
			</InspectorControls>
			<ServerPreview
				block="advercio-news-blocks/special-news"
				attributes={ attributes }
				label={ __( 'Advercio Special News', 'advercio-news-blocks' ) }
				icon={ specialIcon }
			/>
		</div>
	);
}

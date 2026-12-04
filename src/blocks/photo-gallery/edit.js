import {
	BlockControls,
	InspectorControls,
	MediaPlaceholder,
	MediaUpload,
	MediaUploadCheck,
	useBlockProps,
} from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	TextControl,
	ToggleControl,
	ToolbarButton,
	ToolbarGroup,
} from '@wordpress/components';
import { __, sprintf } from '@wordpress/i18n';
import {
	ColumnControls,
	ImageControls,
	ServerPreview,
	TitleControls,
} from '../../components';
import { galleryIcon } from '../../utils/icons';
import { updateItem } from '../../utils/attributes';

const MAX_IMAGES = 60;

export default function Edit( { attributes, setAttributes } ) {
	const { images = [] } = attributes;
	const blockProps = useBlockProps();

	// Keep captions/credits typed in the block when re-selecting images.
	const onSelect = ( media ) => {
		const next = ( Array.isArray( media ) ? media : [ media ] )
			.slice( 0, MAX_IMAGES )
			.map( ( item ) => {
				const existing =
					images.find( ( img ) => img.id === item.id ) || {};
				return {
					id: item.id,
					caption: existing.caption ?? '',
					credit: existing.credit ?? '',
				};
			} );
		setAttributes( { images: next } );
	};

	if ( ! images.length ) {
		return (
			<div { ...blockProps }>
				<MediaPlaceholder
					icon={ galleryIcon }
					labels={ {
						title: __(
							'Advercio Photo Gallery',
							'advercio-news-blocks'
						),
						instructions: __(
							'Upload images or choose them from the Media Library.',
							'advercio-news-blocks'
						),
					} }
					accept="image/*"
					allowedTypes={ [ 'image' ] }
					multiple
					onSelect={ onSelect }
				/>
			</div>
		);
	}

	return (
		<div { ...blockProps }>
			<BlockControls>
				<ToolbarGroup>
					<MediaUploadCheck>
						<MediaUpload
							allowedTypes={ [ 'image' ] }
							multiple
							gallery
							value={ images.map( ( img ) => img.id ) }
							onSelect={ onSelect }
							render={ ( { open } ) => (
								<ToolbarButton onClick={ open }>
									{ __(
										'Edit images',
										'advercio-news-blocks'
									) }
								</ToolbarButton>
							) }
						/>
					</MediaUploadCheck>
				</ToolbarGroup>
			</BlockControls>
			<InspectorControls>
				<PanelBody title={ __( 'Gallery', 'advercio-news-blocks' ) }>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Layout', 'advercio-news-blocks' ) }
						value={ attributes.layout }
						options={ [
							{
								value: 'grid',
								label: __(
									'Even grid',
									'advercio-news-blocks'
								),
							},
							{
								value: 'featured',
								label: __(
									'Large first photo',
									'advercio-news-blocks'
								),
							},
							{
								value: 'masonry',
								label: __(
									'Masonry (original proportions)',
									'advercio-news-blocks'
								),
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { layout: value } )
						}
					/>
					<ColumnControls
						attributes={ attributes }
						setAttributes={ setAttributes }
						max={ 6 }
					/>
					<ImageControls
						attributes={ attributes }
						setAttributes={ setAttributes }
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Open photos in a lightbox',
							'advercio-news-blocks'
						) }
						checked={ attributes.lightbox }
						onChange={ ( value ) =>
							setAttributes( { lightbox: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Show captions', 'advercio-news-blocks' ) }
						checked={ attributes.showCaptions }
						onChange={ ( value ) =>
							setAttributes( { showCaptions: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Show photo credits',
							'advercio-news-blocks'
						) }
						checked={ attributes.showCredits }
						onChange={ ( value ) =>
							setAttributes( { showCredits: value } )
						}
					/>
				</PanelBody>
				<PanelBody
					title={ __(
						'Captions and credits',
						'advercio-news-blocks'
					) }
					initialOpen={ false }
				>
					<p className="description">
						{ __(
							'An empty caption uses the caption from the Media Library.',
							'advercio-news-blocks'
						) }
					</p>
					{ images.map( ( image, index ) => (
						<div className="anb-repeater__item" key={ image.id }>
							<strong>
								{ sprintf(
									/* translators: %d: photo number. */
									__( 'Photo %d', 'advercio-news-blocks' ),
									index + 1
								) }
							</strong>
							<TextControl
								__next40pxDefaultSize
								__nextHasNoMarginBottom
								label={ __(
									'Caption',
									'advercio-news-blocks'
								) }
								value={ image.caption || '' }
								onChange={ ( caption ) =>
									setAttributes( {
										images: updateItem( images, index, {
											caption,
										} ),
									} )
								}
							/>
							<TextControl
								__next40pxDefaultSize
								__nextHasNoMarginBottom
								label={ __(
									'Credit (photographer or agency)',
									'advercio-news-blocks'
								) }
								value={ image.credit || '' }
								onChange={ ( credit ) =>
									setAttributes( {
										images: updateItem( images, index, {
											credit,
										} ),
									} )
								}
							/>
						</div>
					) ) }
				</PanelBody>
				<TitleControls
					attributes={ attributes }
					setAttributes={ setAttributes }
				/>
			</InspectorControls>
			<ServerPreview
				block="advercio-news-blocks/photo-gallery"
				attributes={ attributes }
				label={ __( 'Advercio Photo Gallery', 'advercio-news-blocks' ) }
				icon={ galleryIcon }
			/>
		</div>
	);
}

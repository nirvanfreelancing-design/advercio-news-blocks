import {
	InspectorControls,
	MediaPlaceholder,
	MediaUpload,
	MediaUploadCheck,
	useBlockProps,
} from '@wordpress/block-editor';
import {
	Button,
	ExternalLink,
	Notice,
	PanelBody,
	RangeControl,
	SelectControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import { ServerPreview } from '../../components';
import { adIcon } from '../../utils/icons';
import { getEditorData } from '../../utils/editor-data';

export default function Edit( { attributes, setAttributes } ) {
	const { adType, imageId, codeId } = attributes;
	const { adCodes, canManageAdCodes, adCodesUrl } = getEditorData();
	const blockProps = useBlockProps();

	const imagePicker = (
		<MediaUploadCheck>
			<MediaUpload
				allowedTypes={ [ 'image' ] }
				value={ imageId }
				onSelect={ ( media ) =>
					setAttributes( {
						imageId: media.id,
						imageAlt: attributes.imageAlt || media.alt || '',
					} )
				}
				render={ ( { open } ) => (
					<Button variant="secondary" onClick={ open }>
						{ imageId
							? __( 'Replace image', 'advercio-news-blocks' )
							: __( 'Choose image', 'advercio-news-blocks' ) }
					</Button>
				) }
			/>
		</MediaUploadCheck>
	);

	const showImagePlaceholder = adType === 'image' && ! imageId;

	return (
		<div { ...blockProps }>
			<InspectorControls>
				<PanelBody
					title={ __( 'Advertisement', 'advercio-news-blocks' ) }
				>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Type', 'advercio-news-blocks' ) }
						value={ adType }
						options={ [
							{
								value: 'image',
								label: __(
									'Image with link',
									'advercio-news-blocks'
								),
							},
							{
								value: 'code',
								label: __(
									'Ad code (HTML / ad network)',
									'advercio-news-blocks'
								),
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { adType: value } )
						}
					/>
					{ adType === 'image' ? (
						<>
							{ imagePicker }
							<TextControl
								__next40pxDefaultSize
								__nextHasNoMarginBottom
								label={ __(
									'Alternative text',
									'advercio-news-blocks'
								) }
								help={ __(
									'Describe the advert for screen-reader users.',
									'advercio-news-blocks'
								) }
								value={ attributes.imageAlt }
								onChange={ ( value ) =>
									setAttributes( { imageAlt: value } )
								}
							/>
							<TextControl
								__next40pxDefaultSize
								__nextHasNoMarginBottom
								type="url"
								label={ __(
									'Link (https://…)',
									'advercio-news-blocks'
								) }
								value={ attributes.linkUrl }
								onChange={ ( value ) =>
									setAttributes( { linkUrl: value } )
								}
							/>
							<ToggleControl
								__nextHasNoMarginBottom
								label={ __(
									'Open in a new tab',
									'advercio-news-blocks'
								) }
								checked={ attributes.newTab }
								onChange={ ( value ) =>
									setAttributes( { newTab: value } )
								}
							/>
							<ToggleControl
								__nextHasNoMarginBottom
								label={ __(
									'Mark the link as sponsored (rel="sponsored")',
									'advercio-news-blocks'
								) }
								checked={ attributes.sponsored }
								onChange={ ( value ) =>
									setAttributes( { sponsored: value } )
								}
							/>
						</>
					) : (
						<>
							{ adCodes.length > 0 ? (
								<SelectControl
									__next40pxDefaultSize
									__nextHasNoMarginBottom
									label={ __(
										'Ad code',
										'advercio-news-blocks'
									) }
									value={ codeId }
									options={ [
										{
											value: 0,
											label: __(
												'— Choose —',
												'advercio-news-blocks'
											),
										},
										...adCodes.map( ( code ) => ( {
											value: code.id,
											label: code.title,
										} ) ),
									] }
									onChange={ ( value ) =>
										setAttributes( {
											codeId: parseInt( value, 10 ) || 0,
										} )
									}
								/>
							) : (
								<Notice status="info" isDismissible={ false }>
									{ __(
										'No ad codes yet. An administrator creates them under News Blocks → Ad codes.',
										'advercio-news-blocks'
									) }
								</Notice>
							) }
							<p className="description">
								{ __(
									'For security, ad code is stored by administrators outside the post and only its name is chosen here. It never runs inside the editor.',
									'advercio-news-blocks'
								) }
							</p>
							{ canManageAdCodes && adCodesUrl && (
								<ExternalLink href={ adCodesUrl }>
									{ __(
										'Manage ad codes',
										'advercio-news-blocks'
									) }
								</ExternalLink>
							) }
						</>
					) }
				</PanelBody>
				<PanelBody title={ __( 'Placement', 'advercio-news-blocks' ) }>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Alignment', 'advercio-news-blocks' ) }
						value={ attributes.alignment }
						options={ [
							{
								value: 'left',
								label: __( 'Left', 'advercio-news-blocks' ),
							},
							{
								value: 'center',
								label: __( 'Centre', 'advercio-news-blocks' ),
							},
							{
								value: 'right',
								label: __( 'Right', 'advercio-news-blocks' ),
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { alignment: value } )
						}
					/>
					<RangeControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Maximum width (px, 0 = full width)',
							'advercio-news-blocks'
						) }
						value={ attributes.maxWidth }
						min={ 0 }
						max={ 1600 }
						step={ 10 }
						onChange={ ( value ) =>
							setAttributes( { maxWidth: value || 0 } )
						}
					/>
					<RangeControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Reserved height (px)',
							'advercio-news-blocks'
						) }
						help={ __(
							'Reserve space for ad network units so the page does not jump when the ad loads.',
							'advercio-news-blocks'
						) }
						value={ attributes.minHeight }
						min={ 0 }
						max={ 1200 }
						step={ 10 }
						onChange={ ( value ) =>
							setAttributes( { minHeight: value || 0 } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Show on desktop',
							'advercio-news-blocks'
						) }
						checked={ attributes.showOnDesktop }
						onChange={ ( value ) =>
							setAttributes( { showOnDesktop: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Show on tablet', 'advercio-news-blocks' ) }
						checked={ attributes.showOnTablet }
						onChange={ ( value ) =>
							setAttributes( { showOnTablet: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Show on mobile', 'advercio-news-blocks' ) }
						checked={ attributes.showOnMobile }
						onChange={ ( value ) =>
							setAttributes( { showOnMobile: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Show "Advertisement" label',
							'advercio-news-blocks'
						) }
						checked={ attributes.showAdLabel }
						onChange={ ( value ) =>
							setAttributes( { showAdLabel: value } )
						}
					/>
					{ attributes.showAdLabel && (
						<TextControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __( 'Label text', 'advercio-news-blocks' ) }
							placeholder={ __(
								'Advertisement',
								'advercio-news-blocks'
							) }
							value={ attributes.adLabel }
							onChange={ ( value ) =>
								setAttributes( { adLabel: value } )
							}
						/>
					) }
				</PanelBody>
			</InspectorControls>
			{ showImagePlaceholder ? (
				<MediaPlaceholder
					icon={ adIcon }
					labels={ {
						title: __(
							'Advercio Advertisement',
							'advercio-news-blocks'
						),
						instructions: __(
							'Upload or choose the advert image, or switch the type to "Ad code" in the sidebar.',
							'advercio-news-blocks'
						),
					} }
					accept="image/*"
					allowedTypes={ [ 'image' ] }
					onSelect={ ( media ) =>
						setAttributes( {
							imageId: media.id,
							imageAlt: media.alt || '',
						} )
					}
				/>
			) : (
				<ServerPreview
					block="advercio-news-blocks/advertisement"
					attributes={ attributes }
					label={ __(
						'Advercio Advertisement',
						'advercio-news-blocks'
					) }
					icon={ adIcon }
				/>
			) }
		</div>
	);
}

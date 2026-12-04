import {
	InspectorControls,
	MediaUpload,
	MediaUploadCheck,
	useBlockProps,
} from '@wordpress/block-editor';
import {
	Button,
	PanelBody,
	SelectControl,
	TextControl,
	ToggleControl,
	RangeControl,
} from '@wordpress/components';
import { __, sprintf } from '@wordpress/i18n';
import {
	ColumnControls,
	ServerPreview,
	TermSelector,
	TitleControls,
} from '../../components';
import { videoIcon } from '../../utils/icons';
import { youtubeId, youtubeThumbnail } from '../../utils/youtube';
import { moveItem, updateItem } from '../../utils/attributes';

const MAX_VIDEOS = 24;

function VideoItem( { video, index, total, onChange, onMove, onRemove } ) {
	const ytId = youtubeId( video.url || '' );
	const durationValid =
		! video.duration || /^(\d{1,2}:)?\d{1,2}:\d{2}$/.test( video.duration );
	return (
		<div className="anb-repeater__item">
			<div className="anb-repeater__head">
				<strong>
					{ sprintf(
						/* translators: %d: video number. */
						__( 'Video %d', 'advercio-news-blocks' ),
						index + 1
					) }
				</strong>
				<span>
					<Button
						size="small"
						icon="arrow-up-alt2"
						label={ __( 'Move up', 'advercio-news-blocks' ) }
						disabled={ index === 0 }
						onClick={ () => onMove( index - 1 ) }
					/>
					<Button
						size="small"
						icon="arrow-down-alt2"
						label={ __( 'Move down', 'advercio-news-blocks' ) }
						disabled={ index === total - 1 }
						onClick={ () => onMove( index + 1 ) }
					/>
					<Button
						size="small"
						icon="trash"
						isDestructive
						label={ __( 'Remove video', 'advercio-news-blocks' ) }
						onClick={ onRemove }
					/>
				</span>
			</div>
			<TextControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				type="url"
				label={ __( 'YouTube or Vimeo URL', 'advercio-news-blocks' ) }
				help={
					ytId
						? __(
								'YouTube video detected.',
								'advercio-news-blocks'
							)
						: __(
								'Or choose a video file from the Media Library below.',
								'advercio-news-blocks'
							)
				}
				value={ video.url || '' }
				onChange={ ( url ) => onChange( { url } ) }
			/>
			{ ytId && ! video.thumbnailId && (
				<img
					className="anb-repeater__thumb"
					src={ youtubeThumbnail( ytId ) }
					alt=""
				/>
			) }
			<MediaUploadCheck>
				<MediaUpload
					allowedTypes={ [ 'video' ] }
					value={ video.mediaId }
					onSelect={ ( media ) =>
						onChange( {
							mediaId: media.id,
							url: '',
							title: video.title || media.title || '',
						} )
					}
					render={ ( { open } ) => (
						<Button
							variant="secondary"
							size="compact"
							onClick={ open }
						>
							{ video.mediaId
								? __(
										'Replace video file',
										'advercio-news-blocks'
									)
								: __(
										'Use a Media Library video',
										'advercio-news-blocks'
									) }
						</Button>
					) }
				/>
			</MediaUploadCheck>
			<TextControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ __( 'Title', 'advercio-news-blocks' ) }
				value={ video.title || '' }
				onChange={ ( title ) => onChange( { title } ) }
			/>
			<TextControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ __( 'Duration (m:ss)', 'advercio-news-blocks' ) }
				help={
					durationValid
						? ''
						: __(
								'Use the form 4:05 or 1:02:30.',
								'advercio-news-blocks'
							)
				}
				value={ video.duration || '' }
				onChange={ ( duration ) => onChange( { duration } ) }
			/>
			<MediaUploadCheck>
				<MediaUpload
					allowedTypes={ [ 'image' ] }
					value={ video.thumbnailId }
					onSelect={ ( media ) =>
						onChange( { thumbnailId: media.id } )
					}
					render={ ( { open } ) => (
						<div className="anb-repeater__row">
							<Button
								variant="secondary"
								size="compact"
								onClick={ open }
							>
								{ video.thumbnailId
									? __(
											'Replace thumbnail',
											'advercio-news-blocks'
										)
									: __(
											'Custom thumbnail',
											'advercio-news-blocks'
										) }
							</Button>
							{ !! video.thumbnailId && (
								<Button
									variant="link"
									isDestructive
									onClick={ () =>
										onChange( { thumbnailId: 0 } )
									}
								>
									{ __( 'Remove', 'advercio-news-blocks' ) }
								</Button>
							) }
						</div>
					) }
				/>
			</MediaUploadCheck>
		</div>
	);
}

export default function Edit( { attributes, setAttributes } ) {
	const { source, videos = [] } = attributes;
	const setVideos = ( next ) => setAttributes( { videos: next } );

	return (
		<div { ...useBlockProps() }>
			<InspectorControls>
				<PanelBody title={ __( 'Videos', 'advercio-news-blocks' ) }>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Source', 'advercio-news-blocks' ) }
						value={ source }
						options={ [
							{
								value: 'manual',
								label: __(
									'Video links and files',
									'advercio-news-blocks'
								),
							},
							{
								value: 'posts',
								label: __(
									'Video articles (from categories or tags)',
									'advercio-news-blocks'
								),
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { source: value } )
						}
					/>
					{ source === 'manual' ? (
						<>
							{ videos.map( ( video, index ) => (
								<VideoItem
									key={ index }
									video={ video }
									index={ index }
									total={ videos.length }
									onChange={ ( changes ) =>
										setVideos(
											updateItem( videos, index, changes )
										)
									}
									onMove={ ( to ) =>
										setVideos(
											moveItem( videos, index, to )
										)
									}
									onRemove={ () =>
										setVideos(
											videos.filter(
												( _, i ) => i !== index
											)
										)
									}
								/>
							) ) }
							{ videos.length < MAX_VIDEOS && (
								<Button
									variant="primary"
									onClick={ () =>
										setVideos( [
											...videos,
											{
												url: '',
												title: '',
												duration: '',
											},
										] )
									}
								>
									{ __(
										'Add video',
										'advercio-news-blocks'
									) }
								</Button>
							) }
							<p className="description">
								{ __(
									'YouTube videos play in privacy-enhanced mode and load only when clicked. Only link to videos you are allowed to publish.',
									'advercio-news-blocks'
								) }
							</p>
						</>
					) : (
						<>
							<TermSelector
								taxonomy="category"
								label={ __(
									'Categories',
									'advercio-news-blocks'
								) }
								value={ attributes.categories }
								onChange={ ( ids ) =>
									setAttributes( { categories: ids } )
								}
							/>
							<TermSelector
								taxonomy="post_tag"
								label={ __( 'Tags', 'advercio-news-blocks' ) }
								value={ attributes.tags }
								onChange={ ( ids ) =>
									setAttributes( { tags: ids } )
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
						</>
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
						value={ attributes.layout }
						options={ [
							{
								value: 'grid',
								label: __( 'Grid', 'advercio-news-blocks' ),
							},
							{
								value: 'featured',
								label: __(
									'Large first video',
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
						max={ 4 }
					/>
					{ source === 'manual' && (
						<SelectControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __(
								'When a visitor clicks play',
								'advercio-news-blocks'
							) }
							value={ attributes.playMode }
							options={ [
								{
									value: 'inline',
									label: __(
										'Play here',
										'advercio-news-blocks'
									),
								},
								{
									value: 'link',
									label: __(
										'Open the video page',
										'advercio-news-blocks'
									),
								},
							] }
							onChange={ ( value ) =>
								setAttributes( { playMode: value } )
							}
						/>
					) }
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Show titles', 'advercio-news-blocks' ) }
						checked={ attributes.showTitle }
						onChange={ ( value ) =>
							setAttributes( { showTitle: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Show durations', 'advercio-news-blocks' ) }
						checked={ attributes.showDuration }
						onChange={ ( value ) =>
							setAttributes( { showDuration: value } )
						}
					/>
				</PanelBody>
				<TitleControls
					attributes={ attributes }
					setAttributes={ setAttributes }
				/>
			</InspectorControls>
			<ServerPreview
				block="advercio-news-blocks/video-news"
				attributes={ attributes }
				label={ __( 'Advercio Video News', 'advercio-news-blocks' ) }
				icon={ videoIcon }
			/>
		</div>
	);
}

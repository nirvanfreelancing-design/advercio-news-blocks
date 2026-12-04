/**
 * Article query settings shared by the news blocks.
 */
import {
	PanelBody,
	RangeControl,
	SelectControl,
	ToggleControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import TermSelector from './term-selector';

/**
 * @param {Object}                    props                Props.
 * @param {Object}                    props.attributes     Attributes.
 * @param {(attrs: Object) => void}   props.setAttributes  Setter.
 * @param {number}                    props.maxPosts       Max posts.
 * @param {boolean}                   props.showTags       Show tag filter.
 * @param {boolean}                   props.showOrder      Show ordering.
 * @param {boolean}                   props.showOffset     Show offset.
 * @param {boolean}                   props.showCategories Show category filter.
 * @param {string}                    props.title          Panel title.
 * @param {import("react").ReactNode} props.children       Extra controls.
 */
export default function QueryControls( {
	attributes,
	setAttributes,
	maxPosts = 24,
	showTags = true,
	showOrder = true,
	showOffset = true,
	showCategories = true,
	title,
	children,
} ) {
	const {
		postsToShow,
		categories = [],
		tags = [],
		orderBy,
		order,
		offset,
		excludeCurrent,
		excludeDisplayed,
	} = attributes;

	return (
		<PanelBody title={ title || __( 'Articles', 'advercio-news-blocks' ) }>
			{ children }
			<RangeControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ __( 'Number of articles', 'advercio-news-blocks' ) }
				value={ postsToShow }
				min={ 1 }
				max={ maxPosts }
				onChange={ ( value ) =>
					setAttributes( { postsToShow: value || 1 } )
				}
			/>
			{ showCategories && (
				<TermSelector
					taxonomy="category"
					label={ __( 'Categories', 'advercio-news-blocks' ) }
					value={ categories }
					onChange={ ( ids ) => setAttributes( { categories: ids } ) }
				/>
			) }
			{ showTags && (
				<TermSelector
					taxonomy="post_tag"
					label={ __( 'Tags', 'advercio-news-blocks' ) }
					value={ tags }
					onChange={ ( ids ) => setAttributes( { tags: ids } ) }
				/>
			) }
			{ showOrder && (
				<>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Order by', 'advercio-news-blocks' ) }
						value={ orderBy }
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
								value: 'title',
								label: __( 'Title', 'advercio-news-blocks' ),
							},
							{
								value: 'comment_count',
								label: __(
									'Comment count',
									'advercio-news-blocks'
								),
							},
							{
								value: 'rand',
								label: __( 'Random', 'advercio-news-blocks' ),
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { orderBy: value } )
						}
					/>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Order', 'advercio-news-blocks' ) }
						value={ order }
						options={ [
							{
								value: 'desc',
								label: __(
									'Newest / Z → A first',
									'advercio-news-blocks'
								),
							},
							{
								value: 'asc',
								label: __(
									'Oldest / A → Z first',
									'advercio-news-blocks'
								),
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { order: value } )
						}
					/>
				</>
			) }
			{ showOffset && (
				<RangeControl
					__next40pxDefaultSize
					__nextHasNoMarginBottom
					label={ __(
						'Skip the first N articles',
						'advercio-news-blocks'
					) }
					value={ offset }
					min={ 0 }
					max={ 50 }
					onChange={ ( value ) =>
						setAttributes( { offset: value || 0 } )
					}
				/>
			) }
			<ToggleControl
				__nextHasNoMarginBottom
				label={ __(
					'Exclude the article being viewed',
					'advercio-news-blocks'
				) }
				checked={ !! excludeCurrent }
				onChange={ ( value ) =>
					setAttributes( { excludeCurrent: value } )
				}
			/>
			<ToggleControl
				__nextHasNoMarginBottom
				label={ __(
					'Skip articles shown by earlier Advercio blocks',
					'advercio-news-blocks'
				) }
				help={ __(
					'Avoids duplicates on a homepage. Only blocks above this one on the page count.',
					'advercio-news-blocks'
				) }
				checked={ !! excludeDisplayed }
				onChange={ ( value ) =>
					setAttributes( { excludeDisplayed: value } )
				}
			/>
		</PanelBody>
	);
}

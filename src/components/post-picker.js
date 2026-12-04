/**
 * Manual article selection: search published posts, keep an ordered list.
 */
import { Button, SearchControl, Spinner } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import { useState } from '@wordpress/element';
import { decodeEntities } from '@wordpress/html-entities';
import { __, sprintf } from '@wordpress/i18n';
import { moveItem } from '../utils/attributes';

/**
 * @param {Object}                  props          Props.
 * @param {number[]}                props.value    Selected post ids (ordered).
 * @param {(ids: number[]) => void} props.onChange Called with new ids.
 * @param {number}                  props.max      Max posts.
 */
export default function PostPicker( { value = [], onChange, max = 20 } ) {
	const [ search, setSearch ] = useState( '' );
	const { results, selected, isLoading } = useSelect(
		( select ) => {
			const { getEntityRecords, isResolving } = select( coreStore );
			const fields = { status: 'publish', _fields: 'id,title,date' };
			const searchQuery = { ...fields, per_page: 10, search };
			return {
				results:
					search.length > 1
						? getEntityRecords( 'postType', 'post', searchQuery ) ||
							[]
						: [],
				isLoading:
					search.length > 1 &&
					isResolving( 'getEntityRecords', [
						'postType',
						'post',
						searchQuery,
					] ),
				selected: value.length
					? getEntityRecords( 'postType', 'post', {
							...fields,
							include: value,
							per_page: value.length,
						} ) || []
					: [],
			};
		},
		[ search, value ]
	);

	const titleOf = ( id ) => {
		const post = [ ...selected, ...results ].find( ( p ) => p.id === id );
		return post
			? decodeEntities( post.title?.rendered || '' ) ||
					__( '(no title)', 'advercio-news-blocks' )
			: `#${ id }`;
	};

	return (
		<div className="anb-post-picker">
			{ value.length > 0 && (
				<ol className="anb-post-picker__selected">
					{ value.map( ( id, index ) => (
						<li key={ id }>
							<span className="anb-post-picker__title">
								{ titleOf( id ) }
							</span>
							<span className="anb-post-picker__actions">
								<Button
									size="small"
									icon="arrow-up-alt2"
									label={ __(
										'Move up',
										'advercio-news-blocks'
									) }
									disabled={ index === 0 }
									onClick={ () =>
										onChange(
											moveItem( value, index, index - 1 )
										)
									}
								/>
								<Button
									size="small"
									icon="arrow-down-alt2"
									label={ __(
										'Move down',
										'advercio-news-blocks'
									) }
									disabled={ index === value.length - 1 }
									onClick={ () =>
										onChange(
											moveItem( value, index, index + 1 )
										)
									}
								/>
								<Button
									size="small"
									icon="no-alt"
									isDestructive
									label={ __(
										'Remove',
										'advercio-news-blocks'
									) }
									onClick={ () =>
										onChange(
											value.filter( ( v ) => v !== id )
										)
									}
								/>
							</span>
						</li>
					) ) }
				</ol>
			) }
			{ value.length < max ? (
				<>
					<SearchControl
						__nextHasNoMarginBottom
						label={ __(
							'Search articles',
							'advercio-news-blocks'
						) }
						value={ search }
						onChange={ setSearch }
					/>
					{ isLoading && <Spinner /> }
					{ results.length > 0 && (
						<ul className="anb-post-picker__results">
							{ results
								.filter(
									( post ) => ! value.includes( post.id )
								)
								.map( ( post ) => (
									<li key={ post.id }>
										<Button
											variant="link"
											onClick={ () => {
												onChange( [
													...value,
													post.id,
												] );
												setSearch( '' );
											} }
										>
											{ decodeEntities(
												post.title?.rendered || ''
											) ||
												__(
													'(no title)',
													'advercio-news-blocks'
												) }
										</Button>
									</li>
								) ) }
						</ul>
					) }
				</>
			) : (
				<p className="description">
					{ sprintf(
						/* translators: %d: maximum number of articles. */
						__(
							'Maximum of %d articles reached.',
							'advercio-news-blocks'
						),
						max
					) }
				</p>
			) }
		</div>
	);
}

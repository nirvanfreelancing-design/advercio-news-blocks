/**
 * Move an item inside an array (returns a new array).
 *
 * @param {Array}  list List.
 * @param {number} from Index.
 * @param {number} to   Target index.
 * @return {Array} New list.
 */
export function moveItem( list, from, to ) {
	if ( to < 0 || to >= list.length || from === to ) {
		return list;
	}
	const next = [ ...list ];
	const [ item ] = next.splice( from, 1 );
	next.splice( to, 0, item );
	return next;
}

/**
 * Replace one item in an array (returns a new array).
 *
 * @param {Array}  list    List.
 * @param {number} index   Index.
 * @param {Object} changes Changes merged into the item.
 * @return {Array} New list.
 */
export function updateItem( list, index, changes ) {
	return list.map( ( item, i ) =>
		i === index ? { ...item, ...changes } : item
	);
}

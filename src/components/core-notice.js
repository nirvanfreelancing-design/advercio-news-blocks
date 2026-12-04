/**
 * Inspector notice shown when Advercio News Core is not active.
 */
import { Notice } from '@wordpress/components';
import { getEditorData } from '../utils/editor-data';

/**
 * @param {Object} props          Props.
 * @param {string} props.feature  Core feature key (breaking, featured, trending, labels).
 * @param {string} props.children Message.
 */
export default function CoreNotice( { feature, children } ) {
	const { core } = getEditorData();
	if ( core[ feature ] ) {
		return null;
	}
	return (
		<Notice status="warning" isDismissible={ false }>
			{ children }
		</Notice>
	);
}

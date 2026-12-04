/**
 * Server-rendered block preview (identical markup to the website).
 */
import ServerSideRender from '@wordpress/server-side-render';
import { Placeholder, Spinner } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

function Loading() {
	return (
		<div className="anb-editor-loading">
			<Spinner />
		</div>
	);
}

/**
 * @param {Object} props            Props.
 * @param {string} props.block      Block name.
 * @param {Object} props.attributes Attributes.
 * @param {string} props.label      Block label for the empty placeholder.
 * @param {Object} props.icon       Icon.
 */
export default function ServerPreview( { block, attributes, label, icon } ) {
	return (
		<ServerSideRender
			block={ block }
			attributes={ attributes }
			httpMethod="POST"
			skipBlockSupportAttributes
			LoadingResponsePlaceholder={ Loading }
			EmptyResponsePlaceholder={ () => (
				<Placeholder
					icon={ icon }
					label={ label }
					instructions={ __(
						'Nothing to show with the current settings.',
						'advercio-news-blocks'
					) }
				/>
			) }
		/>
	);
}

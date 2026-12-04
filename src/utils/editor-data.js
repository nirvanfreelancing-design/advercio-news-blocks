/**
 * Data printed by PHP for the editor (see Assets::editor_data()).
 *
 * @return {Object} Editor settings with safe defaults.
 */
export function getEditorData() {
	const data = window.advercioNewsBlocksEditor || {};
	return {
		core: {
			active: false,
			breaking: false,
			featured: false,
			trending: false,
			labels: false,
			views: false,
			version: '',
			...( data.core || {} ),
		},
		labels: Array.isArray( data.labels ) ? data.labels : [],
		adCodes: Array.isArray( data.adCodes ) ? data.adCodes : [],
		canManageAdCodes: !! data.canManageAdCodes,
		adCodesUrl: data.adCodesUrl || '',
		settingsUrl: data.settingsUrl || '',
		display: data.display || {},
	};
}

/**
 * Block icons (24×24 SVG). Original artwork for Advercio News Blocks.
 */
import { SVG, Path, Rect, Circle } from '@wordpress/primitives';

const accent = '#ED7015';

export const breakingIcon = (
	<SVG viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
		<Rect
			x="2"
			y="7"
			width="20"
			height="10"
			rx="2"
			fill="none"
			stroke="currentColor"
			strokeWidth="1.5"
		/>
		<Rect x="2" y="7" width="7" height="10" rx="2" fill={ accent } />
		<Path d="M11 11h9M11 13.5h6" stroke="currentColor" strokeWidth="1.5" />
	</SVG>
);

export const featuredIcon = (
	<SVG viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
		<Rect
			x="2"
			y="4"
			width="20"
			height="13"
			rx="2"
			fill="none"
			stroke="currentColor"
			strokeWidth="1.5"
		/>
		<Path d="M5 14h10" stroke={ accent } strokeWidth="2" />
		<Circle cx="9" cy="20" r="1.2" fill="currentColor" />
		<Circle cx="12" cy="20" r="1.2" fill={ accent } />
		<Circle cx="15" cy="20" r="1.2" fill="currentColor" />
	</SVG>
);

export const latestIcon = (
	<SVG viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
		<Rect
			x="3"
			y="3"
			width="8"
			height="8"
			rx="1.5"
			fill="none"
			stroke="currentColor"
			strokeWidth="1.5"
		/>
		<Rect
			x="13"
			y="3"
			width="8"
			height="8"
			rx="1.5"
			fill="none"
			stroke="currentColor"
			strokeWidth="1.5"
		/>
		<Path d="M3 15h18M3 18.5h12" stroke="currentColor" strokeWidth="1.5" />
		<Circle cx="19" cy="18.5" r="2" fill={ accent } />
	</SVG>
);

export const categoryIcon = (
	<SVG viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
		<Path
			d="M3 5h7l2 2h9v12H3z"
			fill="none"
			stroke="currentColor"
			strokeWidth="1.5"
		/>
		<Path d="M6 11h12M6 14.5h8" stroke={ accent } strokeWidth="1.5" />
	</SVG>
);

export const trendingIcon = (
	<SVG viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
		<Path
			d="M3 17l6-6 4 4 7-8"
			fill="none"
			stroke="currentColor"
			strokeWidth="1.8"
		/>
		<Path d="M15 7h5v5" fill="none" stroke={ accent } strokeWidth="1.8" />
	</SVG>
);

export const gridIcon = (
	<SVG viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
		<Rect x="3" y="3" width="8" height="8" rx="1" fill={ accent } />
		<Rect
			x="13"
			y="3"
			width="8"
			height="8"
			rx="1"
			fill="none"
			stroke="currentColor"
			strokeWidth="1.5"
		/>
		<Rect
			x="3"
			y="13"
			width="8"
			height="8"
			rx="1"
			fill="none"
			stroke="currentColor"
			strokeWidth="1.5"
		/>
		<Rect
			x="13"
			y="13"
			width="8"
			height="8"
			rx="1"
			fill="none"
			stroke="currentColor"
			strokeWidth="1.5"
		/>
	</SVG>
);

export const listIcon = (
	<SVG viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
		<Rect x="3" y="4" width="6" height="5" rx="1" fill={ accent } />
		<Rect
			x="3"
			y="15"
			width="6"
			height="5"
			rx="1"
			fill="none"
			stroke="currentColor"
			strokeWidth="1.5"
		/>
		<Path
			d="M11 5.5h10M11 8h7M11 16.5h10M11 19h7"
			stroke="currentColor"
			strokeWidth="1.5"
		/>
	</SVG>
);

export const videoIcon = (
	<SVG viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
		<Rect
			x="2"
			y="5"
			width="20"
			height="14"
			rx="2"
			fill="none"
			stroke="currentColor"
			strokeWidth="1.5"
		/>
		<Path d="M10 9v6l5-3z" fill={ accent } />
	</SVG>
);

export const galleryIcon = (
	<SVG viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
		<Rect
			x="3"
			y="3"
			width="18"
			height="18"
			rx="2"
			fill="none"
			stroke="currentColor"
			strokeWidth="1.5"
		/>
		<Path
			d="M3 17l5-5 4 4 3-3 6 6"
			fill="none"
			stroke="currentColor"
			strokeWidth="1.5"
		/>
		<Circle cx="16" cy="8" r="2" fill={ accent } />
	</SVG>
);

export const specialIcon = (
	<SVG viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
		<Rect x="2" y="3" width="20" height="7" rx="1.5" fill={ accent } />
		<Rect
			x="2"
			y="13"
			width="9"
			height="8"
			rx="1"
			fill="none"
			stroke="currentColor"
			strokeWidth="1.5"
		/>
		<Rect
			x="13"
			y="13"
			width="9"
			height="8"
			rx="1"
			fill="none"
			stroke="currentColor"
			strokeWidth="1.5"
		/>
	</SVG>
);

export const adIcon = (
	<SVG viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
		<Rect
			x="2"
			y="5"
			width="20"
			height="14"
			rx="2"
			fill="none"
			stroke="currentColor"
			strokeWidth="1.5"
			strokeDasharray="3 2"
		/>
		<Path
			d="M7 15l2.5-6 2.5 6M7.8 13h3.4M14 9v6h1.5a3 3 0 0 0 0-6z"
			fill="none"
			stroke={ accent }
			strokeWidth="1.5"
		/>
	</SVG>
);

export const headingIcon = (
	<SVG viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
		<Rect x="3" y="6" width="3" height="12" fill={ accent } />
		<Path
			d="M9 9h12M9 13h8M9 17h5"
			stroke="currentColor"
			strokeWidth="1.8"
		/>
	</SVG>
);

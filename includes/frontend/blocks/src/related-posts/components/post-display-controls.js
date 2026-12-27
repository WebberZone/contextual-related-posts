import { __ } from '@wordpress/i18n';
import { PanelRow, ToggleControl } from '@wordpress/components';

export const PostDisplayControls = ( {
	show_excerpt: showExcerpt,
	show_author: showAuthor,
	show_date: showDate,
	toggleShowExcerpt,
	toggleShowAuthor,
	toggleShowDate,
} ) => (
	<>
		<PanelRow>
			<ToggleControl
				label={ __( 'Show excerpt', 'contextual-related-posts' ) }
				help={
					showExcerpt
						? __( 'Excerpt displayed', 'contextual-related-posts' )
						: __( 'No excerpt', 'contextual-related-posts' )
				}
				checked={ showExcerpt }
				onChange={ toggleShowExcerpt }
			/>
		</PanelRow>
		<PanelRow>
			<ToggleControl
				label={ __( 'Show author', 'contextual-related-posts' ) }
				help={
					showAuthor
						? __(
								'"by Author Name" displayed',
								'contextual-related-posts'
							)
						: __(
								'No author displayed',
								'contextual-related-posts'
							)
				}
				checked={ showAuthor }
				onChange={ toggleShowAuthor }
			/>
		</PanelRow>
		<PanelRow>
			<ToggleControl
				label={ __( 'Show date', 'contextual-related-posts' ) }
				help={
					showDate
						? __(
								'Date of post displayed',
								'contextual-related-posts'
							)
						: __(
								'Date of post not displayed',
								'contextual-related-posts'
							)
				}
				checked={ showDate }
				onChange={ toggleShowDate }
			/>
		</PanelRow>
	</>
);

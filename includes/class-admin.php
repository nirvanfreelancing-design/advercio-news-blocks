<?php
/**
 * Admin menu and the settings screen.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks;

defined( 'ABSPATH' ) || exit;

/**
 * Admin UI.
 */
final class Admin {

	/**
	 * Settings page slug (also the top-level menu slug).
	 */
	const PAGE = 'advercio-news-blocks';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_filter( 'plugin_action_links_' . ADVERCIO_NEWS_BLOCKS_BASENAME, array( $this, 'action_links' ) );
	}

	/**
	 * Parent menu slug for sub-pages (the ad codes list).
	 *
	 * @return string
	 */
	public static function parent_slug(): string {
		return self::PAGE;
	}

	/**
	 * Settings page URL.
	 *
	 * @return string
	 */
	public static function page_url(): string {
		return admin_url( 'admin.php?page=' . self::PAGE );
	}

	/**
	 * Menu.
	 *
	 * @return void
	 */
	public function menu(): void {
		$cap = Plugin::admin_capability();
		add_menu_page(
			__( 'Advercio News Blocks', 'advercio-news-blocks' ),
			__( 'News Blocks', 'advercio-news-blocks' ),
			$cap,
			self::PAGE,
			array( $this, 'render_page' ),
			'dashicons-screenoptions',
			58
		);
		add_submenu_page( self::PAGE, __( 'Advercio News Blocks settings', 'advercio-news-blocks' ), __( 'Settings', 'advercio-news-blocks' ), $cap, self::PAGE, array( $this, 'render_page' ) );
	}

	/**
	 * Admin assets for the settings screen.
	 *
	 * @param string $hook Screen hook.
	 * @return void
	 */
	public function assets( $hook ): void {
		if ( 'toplevel_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'advercio-news-blocks-admin', ADVERCIO_NEWS_BLOCKS_URL . 'assets/css/admin.css', array(), ADVERCIO_NEWS_BLOCKS_VERSION );
		wp_enqueue_script( 'advercio-news-blocks-admin', ADVERCIO_NEWS_BLOCKS_URL . 'assets/js/admin.js', array( 'wp-color-picker' ), ADVERCIO_NEWS_BLOCKS_VERSION, true );
	}

	/**
	 * "Settings" link on the Plugins screen.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public function action_links( $links ) {
		if ( current_user_can( Plugin::admin_capability() ) ) {
			array_unshift( $links, '<a href="' . esc_url( self::page_url() ) . '">' . esc_html__( 'Settings', 'advercio-news-blocks' ) . '</a>' );
		}
		return $links;
	}

	/**
	 * Field labels (kept here so the schema stays free of translations at load time).
	 *
	 * @return array<string, array<string, string>>
	 */
	public static function labels(): array {
		return array(
			'colors'     => array(
				'_title'     => __( 'Brand colours', 'advercio-news-blocks' ),
				'_help'      => __( 'Used by every block through CSS variables. Choose "Custom" to edit the colours; a preset overwrites them when saved.', 'advercio-news-blocks' ),
				'preset'     => __( 'Colour preset', 'advercio-news-blocks' ),
				'primary'    => __( 'Primary (headings, navy)', 'advercio-news-blocks' ),
				'accent'     => __( 'Accent (labels, links, saffron)', 'advercio-news-blocks' ),
				'highlight'  => __( 'Highlight (breaking, red)', 'advercio-news-blocks' ),
				'background' => __( 'Card background', 'advercio-news-blocks' ),
				'surface'    => __( 'Section background', 'advercio-news-blocks' ),
				'text'       => __( 'Body text', 'advercio-news-blocks' ),
				'muted'      => __( 'Muted text (dates, meta)', 'advercio-news-blocks' ),
			),
			'typography' => array(
				'_title'         => __( 'Typography', 'advercio-news-blocks' ),
				'_help'          => __( 'Leave font fields empty to use the theme fonts. The plugin never loads web fonts itself.', 'advercio-news-blocks' ),
				'heading_font'   => __( 'Headline font family', 'advercio-news-blocks' ),
				'body_font'      => __( 'Body font family', 'advercio-news-blocks' ),
				'base_size'      => __( 'Base font size (px)', 'advercio-news-blocks' ),
				'line_height'    => __( 'Line height (×100, Hindi reads best at 160–175)', 'advercio-news-blocks' ),
				'heading_weight' => __( 'Headline weight', 'advercio-news-blocks' ),
			),
			'layout'     => array(
				'_title'          => __( 'Layout', 'advercio-news-blocks' ),
				'_help'           => __( 'Defaults for blocks whose own setting is "Site default". Columns follow the width of the block itself.', 'advercio-news-blocks' ),
				'aspect_ratio'    => __( 'Image aspect ratio (e.g. 16/9, 4/3, 1/1 or auto)', 'advercio-news-blocks' ),
				'radius'          => __( 'Corner radius (px)', 'advercio-news-blocks' ),
				'gap'             => __( 'Spacing between items (px)', 'advercio-news-blocks' ),
				'content_width'   => __( 'Maximum block width (px, 0 = theme width)', 'advercio-news-blocks' ),
				'columns_desktop' => __( 'Columns on wide blocks (desktop)', 'advercio-news-blocks' ),
				'columns_tablet'  => __( 'Columns on medium blocks (tablet)', 'advercio-news-blocks' ),
				'columns_mobile'  => __( 'Columns on narrow blocks (mobile)', 'advercio-news-blocks' ),
			),
			'display'    => array(
				'_title'         => __( 'Article display defaults', 'advercio-news-blocks' ),
				'_help'          => __( 'Applied to every block that has "Use site-wide display settings" switched on (the default).', 'advercio-news-blocks' ),
				'show_image'     => __( 'Show images', 'advercio-news-blocks' ),
				'show_excerpt'   => __( 'Show excerpts', 'advercio-news-blocks' ),
				'show_date'      => __( 'Show dates', 'advercio-news-blocks' ),
				'show_author'    => __( 'Show author / reporter', 'advercio-news-blocks' ),
				'show_category'  => __( 'Show category', 'advercio-news-blocks' ),
				'show_label'     => __( 'Show editorial label (Advercio News Core)', 'advercio-news-blocks' ),
				'excerpt_length' => __( 'Excerpt length (words)', 'advercio-news-blocks' ),
				'date_format'    => __( 'Date format', 'advercio-news-blocks' ),
			),
			'advanced'   => array(
				'_title'               => __( 'Advanced', 'advercio-news-blocks' ),
				'_help'                => '',
				'output_css_variables' => __( 'Print the colour, font and layout CSS variables', 'advercio-news-blocks' ),
				'load_frontend_css'    => __( 'Load the plugin front-end styles (turn off only if your theme styles the blocks)', 'advercio-news-blocks' ),
				'enable_updates'       => __( 'Check GitHub Releases for plugin updates', 'advercio-news-blocks' ),
				'delete_on_uninstall'  => __( 'Delete plugin settings and ad codes when the plugin is deleted', 'advercio-news-blocks' ),
			),
		);
	}

	/**
	 * Labels for select choices.
	 *
	 * @return array<string, string>
	 */
	public static function choice_labels(): array {
		return array(
			'vsk-awadh' => __( 'VSK Awadh (navy, saffron, red)', 'advercio-news-blocks' ),
			'neutral'   => __( 'Neutral', 'advercio-news-blocks' ),
			'custom'    => __( 'Custom', 'advercio-news-blocks' ),
			'site'      => __( 'Site date format', 'advercio-news-blocks' ),
			'relative'  => __( 'Relative for the last 7 days ("2 hours ago")', 'advercio-news-blocks' ),
		);
	}

	/**
	 * Render one field.
	 *
	 * @param string               $section Section.
	 * @param string               $key     Key.
	 * @param array<string, mixed> $field   Definition.
	 * @param mixed                $value   Current value.
	 * @param string               $label   Label.
	 * @return void
	 */
	private function field( string $section, string $key, array $field, $value, string $label ): void {
		$name    = Settings::OPTION . '[' . $section . '][' . $key . ']';
		$id      = 'anb-' . $section . '-' . $key;
		$choices = self::choice_labels();
		echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th><td>';
		switch ( $field['type'] ) {
			case 'bool':
				printf( '<input type="hidden" name="%1$s" value="0" /><input type="checkbox" id="%2$s" name="%1$s" value="1" %3$s />', esc_attr( $name ), esc_attr( $id ), checked( (bool) $value, true, false ) );
				break;
			case 'color':
				printf( '<input type="text" class="anb-color" id="%1$s" name="%2$s" value="%3$s" data-default-color="%4$s" />', esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ), esc_attr( (string) $field['default'] ) );
				break;
			case 'int':
				printf( '<input type="number" class="small-text" id="%1$s" name="%2$s" value="%3$d" min="%4$d" max="%5$d" />', esc_attr( $id ), esc_attr( $name ), (int) $value, (int) $field['min'], (int) $field['max'] );
				break;
			case 'select':
				printf( '<select id="%1$s" name="%2$s">', esc_attr( $id ), esc_attr( $name ) );
				foreach ( $field['choices'] as $choice ) {
					printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $choice ), selected( $value, $choice, false ), esc_html( $choices[ $choice ] ?? $choice ) );
				}
				echo '</select>';
				break;
			default:
				printf( '<input type="text" class="regular-text" id="%1$s" name="%2$s" value="%3$s" />', esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ) );
				if ( 'font' === $field['type'] ) {
					echo '<p class="description">' . esc_html__( 'Example: "Noto Sans Devanagari", sans-serif', 'advercio-news-blocks' ) . '</p>';
				}
		}//end switch
		echo '</td></tr>';
	}

	/**
	 * Settings page.
	 *
	 * @return void
	 */
	public function render_page(): void {
		if ( ! current_user_can( Plugin::admin_capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to manage these settings.', 'advercio-news-blocks' ) );
		}
		$values   = Settings::all();
		$labels   = self::labels();
		$features = Core_Integration::features();
		?>
		<div class="wrap anb-admin">
			<header class="anb-admin__header">
				<span class="anb-admin__logo" aria-hidden="true">A</span>
				<div>
					<h1><?php esc_html_e( 'Advercio News Blocks', 'advercio-news-blocks' ); ?></h1>
					<p><?php echo esc_html( sprintf( /* translators: %s: version. */ __( 'Version %s · Gutenberg news blocks by Advercio', 'advercio-news-blocks' ), ADVERCIO_NEWS_BLOCKS_VERSION ) ); ?></p>
				</div>
			</header>
			<?php
			/*
			 * WordPress moves admin notices to the wp-header-end marker instead of into the header,
			 * and custom admin pages must print Settings API messages ("Settings saved.") themselves.
			 */
			?>
			<hr class="wp-header-end" />
			<?php settings_errors(); ?>

			<div class="anb-admin__grid">
				<div class="anb-admin__main">
					<form method="post" action="options.php">
						<?php settings_fields( Settings::GROUP ); ?>
						<input type="hidden" name="<?php echo esc_attr( Settings::OPTION ); ?>[_form]" value="1" />
						<?php foreach ( Settings::schema() as $section => $fields ) : ?>
							<section class="anb-card">
								<h2><?php echo esc_html( $labels[ $section ]['_title'] ); ?></h2>
								<?php if ( '' !== $labels[ $section ]['_help'] ) : ?>
									<p class="description"><?php echo esc_html( $labels[ $section ]['_help'] ); ?></p>
								<?php endif; ?>
								<table class="form-table" role="presentation">
									<?php
									foreach ( $fields as $key => $field ) {
										$this->field( $section, $key, $field, $values[ $section ][ $key ], $labels[ $section ][ $key ] ?? $key );
									}
									?>
								</table>
							</section>
						<?php endforeach; ?>
						<?php submit_button(); ?>
					</form>
				</div>

				<aside class="anb-admin__side">
					<section class="anb-card">
						<h2><?php esc_html_e( 'Advercio News Core', 'advercio-news-blocks' ); ?></h2>
						<?php if ( $features['active'] ) : ?>
							<p class="anb-status anb-status--ok"><?php echo esc_html( sprintf( /* translators: %s: version. */ __( 'Active (version %s)', 'advercio-news-blocks' ), Core_Integration::version() ) ); ?></p>
						<?php else : ?>
							<p class="anb-status anb-status--warn"><?php esc_html_e( 'Not active: blocks use WordPress fallbacks.', 'advercio-news-blocks' ); ?></p>
						<?php endif; ?>
						<ul class="anb-features">
							<?php
							$names = array(
								'breaking' => __( 'Breaking headlines', 'advercio-news-blocks' ),
								'featured' => __( 'Featured articles', 'advercio-news-blocks' ),
								'trending' => __( 'Trending rankings', 'advercio-news-blocks' ),
								'labels'   => __( 'Editorial labels', 'advercio-news-blocks' ),
								'views'    => __( 'View counts', 'advercio-news-blocks' ),
								'meta'     => __( 'Reporter names', 'advercio-news-blocks' ),
							);
							foreach ( $names as $key => $name ) {
								printf( '<li class="%1$s">%2$s</li>', $features[ $key ] ? 'is-on' : 'is-off', esc_html( $name ) );
							}
							?>
						</ul>
					</section>
					<section class="anb-card">
						<h2><?php esc_html_e( 'Ad codes', 'advercio-news-blocks' ); ?></h2>
						<p><?php esc_html_e( 'Ad network code (HTML/JavaScript) is stored here, not in posts, and only users who can post unfiltered HTML can save it.', 'advercio-news-blocks' ); ?></p>
						<p><a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . Ad_Codes::POST_TYPE ) ); ?>"><?php esc_html_e( 'Manage ad codes', 'advercio-news-blocks' ); ?></a></p>
					</section>
					<section class="anb-card">
						<h2><?php esc_html_e( 'Blocks', 'advercio-news-blocks' ); ?></h2>
						<p><?php esc_html_e( 'Find every block in the editor inserter under "Advercio News Blocks".', 'advercio-news-blocks' ); ?></p>
						<ul class="anb-block-list">
							<?php foreach ( array_keys( Block_Registration::blocks() ) as $slug ) : ?>
								<li><code><?php echo esc_html( 'advercio-news-blocks/' . $slug ); ?></code></li>
							<?php endforeach; ?>
						</ul>
					</section>
					<section class="anb-card">
						<h2><?php esc_html_e( 'Updates', 'advercio-news-blocks' ); ?></h2>
						<?php $info = Updater::info(); ?>
						<p><?php echo $info['library'] ? esc_html__( 'Update checker installed.', 'advercio-news-blocks' ) : esc_html__( 'Update checker library missing (development copy).', 'advercio-news-blocks' ); ?></p>
						<p><a href="<?php echo esc_url( $info['repository'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'GitHub repository', 'advercio-news-blocks' ); ?></a></p>
					</section>
				</aside>
			</div>
		</div>
		<?php
	}
}

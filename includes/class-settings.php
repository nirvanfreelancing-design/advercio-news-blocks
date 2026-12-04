<?php
/**
 * Global design and display settings.
 *
 * One autoloaded option holds every setting. Values are validated when saved
 * AND when read, so values written outside the Settings API are still safe.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks;

defined( 'ABSPATH' ) || exit;

/**
 * Schema-driven settings store.
 */
final class Settings {

	/**
	 * Option name.
	 */
	const OPTION = 'advercio_news_blocks_settings';

	/**
	 * Settings API group.
	 */
	const GROUP = 'advercio_news_blocks_settings_group';

	/**
	 * Default font stack: system fonts first, then common Devanagari fonts.
	 * No web font is loaded by the plugin; themes decide that.
	 */
	const DEFAULT_FONT = 'system-ui, -apple-system, "Segoe UI", Roboto, "Noto Sans Devanagari", "Mukta", "Hind", Mangal, sans-serif';

	/**
	 * Colour presets.
	 *
	 * @return array<string, array<string, string>>
	 */
	public static function presets(): array {
		return array(
			'vsk-awadh' => array(
				'primary'    => '#142B45',
				'accent'     => '#ED7015',
				'highlight'  => '#A51D16',
				'background' => '#FFFFFF',
				'surface'    => '#F7F8FA',
				'text'       => '#1B2430',
				'muted'      => '#5B6675',
			),
			'neutral'   => array(
				'primary'    => '#1F2937',
				'accent'     => '#2563EB',
				'highlight'  => '#DC2626',
				'background' => '#FFFFFF',
				'surface'    => '#F3F4F6',
				'text'       => '#111827',
				'muted'      => '#6B7280',
			),
		);
	}

	/**
	 * Cached merged values.
	 *
	 * @var array<string, array<string, mixed>>|null
	 */
	private static ?array $cache = null;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_init', array( $this, 'register_setting' ) );
		add_action( 'update_option_' . self::OPTION, array( __CLASS__, 'flush_cache' ) );
		add_action( 'add_option_' . self::OPTION, array( __CLASS__, 'flush_cache' ) );
	}

	/**
	 * Register the option with the Settings API.
	 *
	 * @return void
	 */
	public function register_setting(): void {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Settings schema: section => field => definition.
	 *
	 * Types: color, bool, int (min/max), select (choices), font, aspect.
	 *
	 * @return array<string, array<string, array<string, mixed>>>
	 */
	public static function schema(): array {
		$vsk = self::presets()['vsk-awadh'];
		return array(
			'colors'     => array(
				'preset'     => array(
					'type'    => 'select',
					'default' => 'vsk-awadh',
					'choices' => array( 'vsk-awadh', 'neutral', 'custom' ),
				),
				'primary'    => array(
					'type'    => 'color',
					'default' => $vsk['primary'],
				),
				'accent'     => array(
					'type'    => 'color',
					'default' => $vsk['accent'],
				),
				'highlight'  => array(
					'type'    => 'color',
					'default' => $vsk['highlight'],
				),
				'background' => array(
					'type'    => 'color',
					'default' => $vsk['background'],
				),
				'surface'    => array(
					'type'    => 'color',
					'default' => $vsk['surface'],
				),
				'text'       => array(
					'type'    => 'color',
					'default' => $vsk['text'],
				),
				'muted'      => array(
					'type'    => 'color',
					'default' => $vsk['muted'],
				),
			),
			'typography' => array(
				'heading_font'   => array(
					'type'    => 'font',
					'default' => '',
				),
				'body_font'      => array(
					'type'    => 'font',
					'default' => '',
				),
				'base_size'      => array(
					'type'    => 'int',
					'default' => 16,
					'min'     => 12,
					'max'     => 24,
				),
				'line_height'    => array(
					'type'    => 'int',
					'default' => 160,
					'min'     => 120,
					'max'     => 220,
				),
				'heading_weight' => array(
					'type'    => 'select',
					'default' => '700',
					'choices' => array( '500', '600', '700', '800' ),
				),
			),
			'layout'     => array(
				'aspect_ratio'    => array(
					'type'    => 'aspect',
					'default' => '16/9',
				),
				'radius'          => array(
					'type'    => 'int',
					'default' => 6,
					'min'     => 0,
					'max'     => 32,
				),
				'gap'             => array(
					'type'    => 'int',
					'default' => 24,
					'min'     => 0,
					'max'     => 64,
				),
				'content_width'   => array(
					'type'    => 'int',
					'default' => 0,
					'min'     => 0,
					'max'     => 2400,
				),
				'columns_desktop' => array(
					'type'    => 'int',
					'default' => 3,
					'min'     => 1,
					'max'     => 6,
				),
				'columns_tablet'  => array(
					'type'    => 'int',
					'default' => 2,
					'min'     => 1,
					'max'     => 4,
				),
				'columns_mobile'  => array(
					'type'    => 'int',
					'default' => 1,
					'min'     => 1,
					'max'     => 2,
				),
			),
			'display'    => array(
				'show_image'     => array(
					'type'    => 'bool',
					'default' => true,
				),
				'show_excerpt'   => array(
					'type'    => 'bool',
					'default' => true,
				),
				'show_date'      => array(
					'type'    => 'bool',
					'default' => true,
				),
				'show_author'    => array(
					'type'    => 'bool',
					'default' => false,
				),
				'show_category'  => array(
					'type'    => 'bool',
					'default' => true,
				),
				'show_label'     => array(
					'type'    => 'bool',
					'default' => true,
				),
				'excerpt_length' => array(
					'type'    => 'int',
					'default' => 22,
					'min'     => 5,
					'max'     => 80,
				),
				'date_format'    => array(
					'type'    => 'select',
					'default' => 'site',
					'choices' => array( 'site', 'relative' ),
				),
			),
			'advanced'   => array(
				'output_css_variables' => array(
					'type'    => 'bool',
					'default' => true,
				),
				'load_frontend_css'    => array(
					'type'    => 'bool',
					'default' => true,
				),
				'enable_updates'       => array(
					'type'    => 'bool',
					'default' => true,
				),
				'delete_on_uninstall'  => array(
					'type'    => 'bool',
					'default' => false,
				),
			),
		);
	}

	/**
	 * Default values.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function defaults(): array {
		$out = array();
		foreach ( self::schema() as $section => $fields ) {
			foreach ( $fields as $key => $field ) {
				$out[ $section ][ $key ] = $field['default'];
			}
		}
		return $out;
	}

	/**
	 * All settings, merged with defaults and validated.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function all(): array {
		if ( null === self::$cache ) {
			$stored      = get_option( self::OPTION, array() );
			self::$cache = self::validate( is_array( $stored ) ? $stored : array() );
		}
		return self::$cache;
	}

	/**
	 * One setting.
	 *
	 * @param string $section  Section.
	 * @param string $key      Key.
	 * @param mixed  $fallback Fallback when unknown.
	 * @return mixed
	 */
	public static function get( string $section, string $key, $fallback = null ) {
		$all = self::all();
		return $all[ $section ][ $key ] ?? $fallback;
	}

	/**
	 * Clear the in-request cache.
	 *
	 * @return void
	 */
	public static function flush_cache(): void {
		self::$cache = null;
	}

	/**
	 * Settings API sanitize callback.
	 *
	 * Applies a colour preset when one other than "custom" is chosen.
	 *
	 * @param mixed $input Raw input.
	 * @return array<string, array<string, mixed>>
	 */
	public static function sanitize( $input ): array {
		$input = is_array( $input ) ? wp_unslash( $input ) : array();
		// Unchecked checkboxes are absent from the form: treat missing booleans as false on form submits.
		$from_form = isset( $input['_form'] );
		unset( $input['_form'] );
		$clean = self::validate( $input, $from_form );

		$preset  = $clean['colors']['preset'];
		$presets = self::presets();
		if ( isset( $presets[ $preset ] ) ) {
			foreach ( $presets[ $preset ] as $key => $value ) {
				$clean['colors'][ $key ] = $value;
			}
		}
		return $clean;
	}

	/**
	 * Validate a raw settings array against the schema.
	 *
	 * @param array<string, mixed> $raw              Raw values.
	 * @param bool                 $missing_is_false Treat missing booleans as false.
	 * @return array<string, array<string, mixed>>
	 */
	public static function validate( array $raw, bool $missing_is_false = false ): array {
		$out = array();
		foreach ( self::schema() as $section => $fields ) {
			$values = isset( $raw[ $section ] ) && is_array( $raw[ $section ] ) ? $raw[ $section ] : array();
			foreach ( $fields as $key => $field ) {
				if ( array_key_exists( $key, $values ) ) {
					$out[ $section ][ $key ] = self::sanitize_field( $field, $values[ $key ] );
				} elseif ( $missing_is_false && 'bool' === $field['type'] && isset( $raw[ $section ] ) ) {
					$out[ $section ][ $key ] = false;
				} else {
					$out[ $section ][ $key ] = $field['default'];
				}
			}
		}
		return $out;
	}

	/**
	 * Sanitize one value.
	 *
	 * @param array<string, mixed> $field Field definition.
	 * @param mixed                $value Raw value.
	 * @return mixed
	 */
	public static function sanitize_field( array $field, $value ) {
		switch ( $field['type'] ) {
			case 'bool':
				return in_array( $value, array( true, 1, '1', 'on', 'yes', 'true' ), true );
			case 'int':
				$value = is_numeric( $value ) ? (int) $value : (int) $field['default'];
				return max( (int) $field['min'], min( (int) $field['max'], $value ) );
			case 'color':
				$color = is_string( $value ) ? sanitize_hex_color( trim( $value ) ) : null;
				return $color ? strtoupper( $color ) : $field['default'];
			case 'select':
				$value = is_scalar( $value ) ? (string) $value : '';
				return in_array( $value, $field['choices'], true ) ? $value : $field['default'];
			case 'font':
				return self::sanitize_font( $value );
			case 'aspect':
				return self::sanitize_aspect( $value, (string) $field['default'] );
		}
		return $field['default'];
	}

	/**
	 * Font-family list: letters, digits, spaces, commas, quotes and hyphens only.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_font( $value ): string {
		if ( ! is_string( $value ) ) {
			return '';
		}
		$value = preg_replace( '/[^A-Za-z0-9 ,\'"\-]/', '', $value );
		return substr( trim( (string) preg_replace( '/\s+/', ' ', (string) $value ) ), 0, 200 );
	}

	/**
	 * Aspect ratio "W/H" (both 1–32) or "auto".
	 *
	 * @param mixed  $value    Raw value.
	 * @param string $fallback Fallback.
	 * @return string
	 */
	public static function sanitize_aspect( $value, string $fallback = '16/9' ): string {
		if ( ! is_string( $value ) ) {
			return $fallback;
		}
		$value = str_replace( ' ', '', $value );
		if ( 'auto' === $value ) {
			return 'auto';
		}
		if ( preg_match( '#^(\d{1,2})/(\d{1,2})$#', $value, $m ) && (int) $m[1] > 0 && (int) $m[2] > 0 && (int) $m[1] <= 32 && (int) $m[2] <= 32 ) {
			return (int) $m[1] . '/' . (int) $m[2];
		}
		return $fallback;
	}

	/**
	 * Global display defaults in the shape used by block attributes.
	 *
	 * @return array{showImage: bool, showExcerpt: bool, showDate: bool, showAuthor: bool, showCategory: bool, showLabel: bool, excerptLength: int}
	 */
	public static function display_defaults(): array {
		$d = self::all()['display'];
		return array(
			'showImage'     => (bool) $d['show_image'],
			'showExcerpt'   => (bool) $d['show_excerpt'],
			'showDate'      => (bool) $d['show_date'],
			'showAuthor'    => (bool) $d['show_author'],
			'showCategory'  => (bool) $d['show_category'],
			'showLabel'     => (bool) $d['show_label'],
			'excerptLength' => (int) $d['excerpt_length'],
		);
	}

	/**
	 * CSS custom properties built from the settings (safe to print inside <style>).
	 *
	 * Printed on :root so themes can override any variable with a more specific
	 * selector (for example `body { --anb-color-accent: #c00; }`).
	 *
	 * @return string
	 */
	public static function css_variables(): string {
		$s    = self::all();
		$c    = $s['colors'];
		$t    = $s['typography'];
		$l    = $s['layout'];
		$vars = array(
			'--anb-color-primary'    => $c['primary'],
			'--anb-color-accent'     => $c['accent'],
			'--anb-color-highlight'  => $c['highlight'],
			'--anb-color-background' => $c['background'],
			'--anb-color-surface'    => $c['surface'],
			'--anb-color-text'       => $c['text'],
			'--anb-color-muted'      => $c['muted'],
			'--anb-font-heading'     => '' !== $t['heading_font'] ? $t['heading_font'] : 'inherit',
			'--anb-font-body'        => '' !== $t['body_font'] ? $t['body_font'] : 'inherit',
			'--anb-font-size'        => (int) $t['base_size'] . 'px',
			'--anb-line-height'      => number_format( (int) $t['line_height'] / 100, 2, '.', '' ),
			'--anb-heading-weight'   => $t['heading_weight'],
			'--anb-radius'           => (int) $l['radius'] . 'px',
			'--anb-gap'              => (int) $l['gap'] . 'px',
			'--anb-aspect'           => 'auto' === $l['aspect_ratio'] ? 'auto' : $l['aspect_ratio'],
			'--anb-content-width'    => (int) $l['content_width'] > 0 ? (int) $l['content_width'] . 'px' : 'none',
			'--anb-cols'             => (string) (int) $l['columns_desktop'],
			'--anb-cols-tablet'      => (string) (int) $l['columns_tablet'],
			'--anb-cols-mobile'      => (string) (int) $l['columns_mobile'],
		);
		/**
		 * Filters the global CSS custom properties.
		 *
		 * @param array<string, string> $vars Variable => value.
		 */
		$vars = (array) apply_filters( 'advercio_news_blocks_css_variables', $vars );

		$css = '';
		foreach ( $vars as $name => $value ) {
			$name  = (string) $name;
			$value = (string) $value;
			if ( ! preg_match( '/^--anb-[a-z0-9-]+$/', $name ) || preg_match( '/[<>{};\\\\]/', $value ) ) {
				continue;
			}
			$css .= $name . ':' . $value . ';';
		}
		return ':root{' . $css . '}';
	}
}

<?php

if (!defined('ABSPATH')) {
	exit;
}

class MetaForge_WysiwygField extends MetaForge_Field_Type
{

	public function __construct()
	{
		$this->name = 'wysiwyg';
		$this->label = 'Wysiwyg Editor';
		$this->category = 'content';
	}

	public function render($field, $value = '', $name = null)
	{
		$field_name   = isset($field['name']) ? (string) $field['name'] : '';
		$name         = $name ?: "metaforge[{$field_name}]";
		$editor_id    = function_exists('wp_unique_id') ? wp_unique_id('metaforge_editor_') : uniqid('metaforge_editor_');
		$raw_value    = is_array($value) ? '' : (string) $value;
		$instructions = !empty($field['instructions']) ? $field['instructions'] : '';

		echo '<div class="mfe-field mfe-wysiwyg-field" data-name="' . esc_attr($field_name) . '">';
		if (!empty($field['label'])) {
			echo '<label class="mfe-field-label" for="' . esc_attr($editor_id) . '">' . esc_html($field['label']) . '</label>';
		}
		echo '<div class="mfe-input">';
		echo '<textarea class="mfe-wysiwyg-textarea" id="' . esc_attr($editor_id) . '" name="' . esc_attr($name) . '" rows="8">';
		echo esc_textarea($raw_value);
		echo '</textarea>';
		if (!empty($instructions)) {
			echo '<p class="mfe-field-instructions">' . esc_html($instructions) . '</p>';
		}
		echo '</div>';
		echo '</div>';
	}

	public function format_value($value, $post_id, $field)
	{
		if (!is_string($value) || $value === '') {
			return is_scalar($value) ? (string) $value : '';
		}
		return self::render_content($value);
	}

	/**
	 * Apply paragraph formatting and execute registered shortcodes in WYSIWYG content.
	 *
	 * Sanitize untrusted input before calling this method. Shortcode output is trusted plugin
	 * output and must not be passed through WYSIWYG KSES after execution.
	 *
	 * @param string $value Sanitized WYSIWYG HTML.
	 * @return string
	 */
	public static function format_content( $value )
	{
		if ( ! is_string( $value ) || '' === $value ) {
			return '';
		}

		// Pasted heading text often turns every word separator into a nonbreaking space,
		// which prevents the heading from wrapping in narrow columns.
		$value = preg_replace_callback(
			'#(<h[1-6]\b[^>]*>)(.*?)(</h[1-6]\s*>)#is',
			static function ( $matches ) {
				$heading_content = preg_replace( '/(?:&nbsp;|&#0*160;|&#x0*a0;|\xC2\xA0)/i', ' ', $matches[2] );
				return $matches[1] . $heading_content . $matches[3];
			},
			$value
		);

		$html = function_exists( 'wpautop' ) ? wpautop( $value ) : $value;
		if ( function_exists( 'shortcode_unautop' ) ) {
			$html = shortcode_unautop( $html );
		}

		return function_exists( 'do_shortcode' ) ? do_shortcode( $html ) : $html;
	}

	/**
	 * Sanitize stored/editor HTML, then format it and render registered shortcodes.
	 *
	 * Sanitization happens before shortcode execution so generated forms and
	 * galleries keep their plugin-provided markup.
	 *
	 * @param string $value Raw WYSIWYG HTML.
	 * @return string
	 */
	public static function render_content( $value )
	{
		return self::format_content( self::sanitize_html( $value ) );
	}

	/**
	 * Return expanded post KSES allowed tags preserving span attributes when unfiltered_html is absent.
	 *
	 * @return array
	 */
	public static function get_allowed_html()
	{
		$allowed_html = wp_kses_allowed_html('post');
		$span_allowed = isset($allowed_html['span']) && is_array($allowed_html['span']) ? $allowed_html['span'] : array();
		$allowed_html['span'] = array_merge(
			$span_allowed,
			array(
				'class'            => true,
				'id'               => true,
				'style'            => true,
				'title'            => true,
				'role'             => true,
				'dir'              => true,
				'lang'             => true,
				'xml:lang'         => true,
				'tabindex'         => true,
				'itemprop'         => true,
				'data-*'           => true,
				'aria-hidden'      => true,
				'aria-label'       => true,
				'aria-describedby' => true,
			)
		);
		return $allowed_html;
	}

	/**
	 * Sanitize WYSIWYG HTML and keep iframe embeds only for trusted map URLs.
	 *
	 * @param string $value Raw editor HTML.
	 * @return string
	 */
	public static function sanitize_html( $value )
	{
		if ( ! is_string( $value ) ) {
			return '';
		}

		$allowed_html = self::get_allowed_html();
		$allowed_html['iframe'] = array(
			'src'             => true,
			'height'          => true,
			'width'           => true,
			'frameborder'     => true,
			'allowfullscreen' => true,
			'style'           => true,
			'loading'         => true,
			'referrerpolicy'  => true,
			'title'           => true,
			'allow'           => true,
			'name'            => true,
			'class'           => true,
			'id'              => true,
			'sandbox'         => true,
		);
		$sanitized = wp_kses( $value, $allowed_html );
		return self::filter_iframe_sources( $sanitized );
	}

	/**
	 * Remove iframe embeds that do not use an allowed Google Maps URL.
	 *
	 * @param string $value WYSIWYG HTML.
	 * @return string
	 */
	public static function filter_iframe_sources( $value )
	{
		if ( ! is_string( $value ) ) {
			return '';
		}

		// Temporarily protect trusted iframe pairs while removing all other iframe tags.
		$token_prefix = 'MFE_TRUSTED_MAP_IFRAME_';
		while ( false !== strpos( $value, $token_prefix ) ) {
			$token_prefix .= 'X';
		}
		$trusted_iframes = array();
		$value = preg_replace_callback(
			'#<iframe\b([^>]*)>(.*?)</iframe\s*>#is',
			static function ( $matches ) use ( &$trusted_iframes, $token_prefix ) {
				if ( ! self::is_allowed_map_iframe_src( self::get_iframe_src( $matches[1] ) ) ) {
					return $matches[2];
				}

				$token                     = $token_prefix . count( $trusted_iframes ) . '_';
				$iframe_content            = preg_replace( '#</?iframe\b[^>]*>#i', '', $matches[2] );
				$trusted_iframes[ $token ] = '<iframe' . $matches[1] . '>' . $iframe_content . '</iframe>';
				return $token;
			},
			$value
		);
		$value = preg_replace( '#</?iframe\b[^>]*>#i', '', $value );

		return str_replace( array_keys( $trusted_iframes ), array_values( $trusted_iframes ), $value );
	}

	/**
	 * Read the iframe src value from KSES-normalized attributes.
	 *
	 * @param string $attributes Iframe attributes.
	 * @return string
	 */
	private static function get_iframe_src( $attributes )
	{
		if ( preg_match( '/(?:^|\s)src\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', $attributes, $matches ) ) {
			foreach ( array_slice( $matches, 1 ) as $src ) {
				if ( '' !== $src ) {
					return html_entity_decode( $src, ENT_QUOTES, 'UTF-8' );
				}
			}
		}

		return '';
	}

	/**
	 * Allow only HTTPS Google Maps embed URLs in WYSIWYG iframes.
	 *
	 * @param string $src Iframe src URL.
	 * @return bool
	 */
	private static function is_allowed_map_iframe_src( $src )
	{
		$parts = wp_parse_url( $src );
		if (
			! is_array( $parts )
			|| 'https' !== strtolower( $parts['scheme'] ?? '' )
			|| ! empty( $parts['user'] )
			|| ! empty( $parts['pass'] )
			|| ( isset( $parts['port'] ) && 443 !== (int) $parts['port'] )
		) {
			return false;
		}

		$host = strtolower( rtrim( $parts['host'] ?? '', '.' ) );
		$path = strtolower( $parts['path'] ?? '' );

		return in_array( $host, array( 'google.com', 'www.google.com', 'maps.google.com' ), true )
			&& preg_match( '#^/maps(?:/|$)#', $path );
	}

	public function sanitize($value, $field)
	{
		if (is_array($value)) {
			return '';
		}
		$value = (string) $value;
		if (current_user_can('unfiltered_html')) {
			return self::filter_iframe_sources($value);
		}
		return self::sanitize_html($value);
	}
}

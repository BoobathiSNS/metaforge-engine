<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MetaForge_UrlField extends MetaForge_Field_Type {

	public function __construct() {
		$this->name     = 'url';
		$this->label    = 'URL';
		$this->category = 'basic';
	}

	public function render( $field, $value = '', $name = null ) {
		$name        = $name ?: "metaforge[{$field['name']}]";
		$value       = is_scalar( $value ) ? (string) $value : '';
		$placeholder = ! empty( $field['placeholder'] ) ? $field['placeholder'] : 'https://example.com';
		$required    = ! empty( $field['required'] ) ? ' required="required"' : '';

		echo '<div class="mfe-field mfe-field-url">';
		if ( ! empty( $field['label'] ) ) {
			echo '<label class="mfe-field-label">' . esc_html( $field['label'] ) . '</label>';
		}
		echo '<div class="mfe-input">';
		echo '<input type="url" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" class="regular-text mfe-url-input" autocomplete="url" inputmode="url" placeholder="' . esc_attr( $placeholder ) . '"' . $required . '>';
		echo '</div>';
		echo '</div>';
	}

	public function format_value( $value, $post_id, $field ) {
		return is_scalar( $value ) ? (string) $value : '';
	}

	public function sanitize( $value, $field ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}

		$url = trim( (string) $value );
		if ( $url === '' ) {
			return '';
		}

		$url = esc_url_raw( $url );
		if ( $url === '' || filter_var( $url, FILTER_VALIDATE_URL ) === false ) {
			return '';
		}

		return $url;
	}
}

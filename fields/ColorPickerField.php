<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MetaForge_ColorPickerField extends MetaForge_Field_Type {

	public function __construct() {
		$this->name     = 'color_picker';
		$this->label    = 'Color Picker';
		$this->category = 'basic';
	}

	public function render( $field, $value = '', $name = null ) {
		$field_name   = isset( $field['name'] ) ? (string) $field['name'] : '';
		$name         = $name ?: "metaforge[{$field_name}]";
		$default_raw  = ! empty( $field['default_value'] ) ? (string) $field['default_value'] : '';
		$default_hex  = $this->normalize_hex( $default_raw );
		$default_val  = $default_hex !== '' ? $default_hex : '#ffffff';
		$instructions = ! empty( $field['instructions'] ) ? $field['instructions'] : '';
		$input_id     = function_exists( 'wp_unique_id' ) ? wp_unique_id( 'mfe-color-' ) : uniqid( 'mfe-color-' );

		if ( $value === null ) {
			$value = $default_hex;
		} else {
			$value = is_scalar( $value ) ? trim( (string) $value ) : '';
			if ( $value === '' && $default_hex !== '' && $field_name !== '' && $name === "metaforge[{$field_name}]" ) {
				global $post;
				if ( isset( $post->ID ) && function_exists( 'metadata_exists' ) && ! metadata_exists( 'post', $post->ID, $field_name ) ) {
					$value = $default_hex;
				}
			}
		}

		echo '<div class="mfe-field mfe-field-color mfe-color-picker-field" data-name="' . esc_attr( $field_name ) . '">';
		if ( ! empty( $field['label'] ) ) {
			echo '<label class="mfe-field-label" for="' . esc_attr( $input_id ) . '">' . esc_html( $field['label'] ) . '</label>';
		}
		echo '<div class="mfe-input mfe-color-picker-wrap">';
		echo '<input type="text" id="' . esc_attr( $input_id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" class="mfe-color-picker" data-default-color="' . esc_attr( $default_val ) . '">';
		if ( ! empty( $instructions ) ) {
			echo '<p class="mfe-field-instructions">' . esc_html( $instructions ) . '</p>';
		}
		echo '</div>'; // .mfe-input
		echo '</div>'; // .mfe-color-picker-field
	}

	/**
	 * Normalize a hex color string to #RGB or #RRGGBB, or empty string if invalid.
	 *
	 * @param string $color Raw color value.
	 * @return string
	 */
	private function normalize_hex( $color ) {
		$color = trim( (string) $color );
		if ( $color === '' ) {
			return '';
		}
		if ( $color[0] !== '#' ) {
			$color = '#' . $color;
		}
		if ( preg_match( '/^#(?:[a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/', $color ) ) {
			return $color;
		}
		return '';
	}

	public function sanitize( $value, $field ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		return $this->normalize_hex( (string) $value );
	}
}

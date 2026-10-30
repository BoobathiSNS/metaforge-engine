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
		$name         = $name ?: "metaforge[{$field['name']}]";
		$value        = $value ?: ( $field['default_value'] ?? '#ffffff' );
		$default_val  = ! empty( $field['default_value'] ) ? $field['default_value'] : '#ffffff';
		$instructions = ! empty( $field['instructions'] ) ? $field['instructions'] : '';

		echo '<div class="mfe-field mfe-field-color mfe-color-picker-field" data-name="' . esc_attr( $field['name'] ) . '">';
		if ( ! empty( $field['label'] ) ) {
			echo '<label class="mfe-field-label">' . esc_html( $field['label'] ) . '</label>';
		}
		if ( ! empty( $instructions ) ) {
			echo '<p class="mfe-field-instructions">' . esc_html( $instructions ) . '</p>';
		}
		echo '<div class="mfe-input mfe-color-picker-wrap">';
		echo '<input type="text" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" class="mfe-color-picker" data-default-color="' . esc_attr( $default_val ) . '">';
		echo '</div>'; // .mfe-input
		echo '</div>'; // .mfe-color-picker-field
	}

	public function sanitize( $value, $field ) {
		$value = trim( (string) $value );
		if ( empty( $value ) ) {
			return '';
		}
		if ( $value[0] !== '#' ) {
			$value = '#' . $value;
		}
		if ( preg_match( '/^#[a-fA-F0-9]{6}$/', $value ) || preg_match( '/^#[a-fA-F0-9]{3}$/', $value ) ) {
			return $value;
		}
		return '#ffffff';
	}
}

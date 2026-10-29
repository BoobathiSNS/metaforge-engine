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
		$value        = $value ?: '#ffffff';
		$clean_hex    = ltrim( (string) $value, '#' );
		$default_val  = $field['default_value'] ?? '#ffffff';
		$instructions = ! empty( $field['instructions'] ) ? $field['instructions'] : '';

		echo '<div class="mfe-field mfe-field-color mfe-color-picker-field" data-name="' . esc_attr( $field['name'] ) . '">';
		if ( ! empty( $field['label'] ) ) {
			echo '<label class="mfe-field-label">' . esc_html( $field['label'] ) . '</label>';
		}
		if ( ! empty( $instructions ) ) {
			echo '<p class="mfe-field-instructions">' . esc_html( $instructions ) . '</p>';
		}
		echo '<div class="mfe-input">';
		echo '<div class="mfe-color-picker-ui mfe-color-wrap">';

		// 1. Swatch preview box with hidden native color input inside
		echo '<div class="mfe-color-swatch-box" title="' . esc_attr__( 'Click to choose color', 'metaforge' ) . '">';
		echo '<span class="mfe-color-swatch-preview mfe-color-swatch" style="background-color:' . esc_attr( $value ) . ';"></span>';
		echo '<input type="color" class="mfe-color-native-input mfe-color-input" value="' . esc_attr( $value ) . '" tabindex="-1" aria-label="' . esc_attr__( 'Color picker', 'metaforge' ) . '">';
		echo '</div>';

		// 2. Hex text field with # symbol
		echo '<div class="mfe-color-hex-field">';
		echo '<span class="mfe-color-hash">#</span>';
		echo '<input type="text" name="' . esc_attr( $name ) . '" value="' . esc_attr( $clean_hex ) . '" class="mfe-color-hex-input mfe-color-text" placeholder="FFFFFF" maxlength="7" spellcheck="false" autocomplete="off">';
		echo '</div>';

		// 3. Quick preset dots
		echo '<div class="mfe-color-presets" title="' . esc_attr__( 'Quick palette', 'metaforge' ) . '">';
		$presets = array( '#ffffff', '#000000', '#2563eb', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#64748b' );
		foreach ( $presets as $preset ) {
			echo '<button type="button" class="mfe-color-preset-dot" data-color="' . esc_attr( $preset ) . '" style="background-color:' . esc_attr( $preset ) . ';" title="' . esc_attr( $preset ) . '"></button>';
		}
		echo '</div>';

		// 4. Reset to default button
		echo '<button type="button" class="mfe-color-reset-btn" data-default="' . esc_attr( $default_val ) . '" title="' . esc_attr__( 'Reset to default', 'metaforge' ) . '">';
		echo '<span class="dashicons dashicons-image-rotate"></span>';
		echo '</button>';

		echo '</div>'; // .mfe-color-picker-ui
		echo '</div>'; // .mfe-input
		echo '</div>'; // .mfe-color-picker-field
	}

	public function sanitize( $value, $field ) {
		$value = trim( (string) $value );
		if ( ! empty( $value ) && $value[0] !== '#' ) {
			$value = '#' . $value;
		}
		if ( preg_match( '/^#[a-fA-F0-9]{6}$/', $value ) || preg_match( '/^#[a-fA-F0-9]{3}$/', $value ) ) {
			return $value;
		}
		return '#ffffff';
	}
}

<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MetaForge_NumberField extends MetaForge_Field_Type {

	public function __construct() {
		$this->name     = 'number';
		$this->label    = 'Number';
		$this->category = 'basic';
	}

	public function render( $field, $value = '', $name = null ) {
		$name        = $name ?: "metaforge[{$field['name']}]";
		$placeholder = $field['placeholder'] ?? '';
		$val     = ( $value !== '' && $value !== null ) ? $value : ( $field['default_value'] ?? '' );
		$min_val = ( isset( $field['min'] ) && $field['min'] !== '' ) ? $field['min'] : '-1';

		echo '<div class="mfe-field mfe-field-number">';
			echo '<label class="mfe-field-label">' . esc_html( $field['label'] ) . '</label>';
			echo '<div class="mfe-input">';
				echo '<input type="number" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" class="regular-text mfe-number-input" min="' . esc_attr( $min_val ) . '"';
		if ( isset( $field['max'] ) && $field['max'] !== '' ) {
			echo ' max="' . esc_attr( $field['max'] ) . '"';
		}
		if ( isset( $field['step'] ) && $field['step'] !== '' ) {
			echo ' step="' . esc_attr( $field['step'] ) . '"';
		}
				echo ' placeholder="' . esc_attr( $placeholder ) . '">';
			echo '</div>';
		echo '</div>';
	}

	public function sanitize( $value, $field ) {
		if ( $value === '' || $value === null ) {
			return '';
		}
		return is_numeric( $value ) ? (float) $value : sanitize_text_field( $value );
	}
}

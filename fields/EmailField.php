<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MetaForge_EmailField extends MetaForge_Field_Type {

	public function __construct() {
		$this->name     = 'email';
		$this->label    = 'Email';
		$this->category = 'basic';
	}

	public function render( $field, $value = '', $name = null ) {
		$name        = $name ?: "metaforge[{$field['name']}]";
		$value       = is_scalar( $value ) ? (string) $value : '';
		$placeholder = ! empty( $field['placeholder'] ) ? $field['placeholder'] : 'name@example.com';
		$required    = ! empty( $field['required'] ) ? ' required="required"' : '';

		echo '<div class="mfe-field mfe-field-email">';
		if ( ! empty( $field['label'] ) ) {
			echo '<label class="mfe-field-label">' . esc_html( $field['label'] ) . '</label>';
		}
		echo '<div class="mfe-input">';
		echo '<input type="email" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" class="regular-text mfe-email-input" autocomplete="email" placeholder="' . esc_attr( $placeholder ) . '"' . $required . '>';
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

		$email = sanitize_email( trim( (string) $value ) );
		return is_email( $email ) ? $email : '';
	}
}

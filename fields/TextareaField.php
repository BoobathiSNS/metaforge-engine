<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MetaForge_TextareaField extends MetaForge_Field_Type {

	public function __construct() {
		$this->name     = 'textarea';
		$this->label    = 'Textarea';
		$this->category = 'basic';
	}

	public function render( $field, $value = '', $name = null ) {
		$name = $name ?: "metaforge[{$field['name']}]";
		$rows = ! empty( $field['rows'] ) ? intval( $field['rows'] ) : 4;

		echo '<div class="mfe-field">';
			echo '<label>' . esc_html( $field['label'] ) . '</label>';
			echo '<div class="mfe-input">';
				echo '<textarea name="' . esc_attr( $name ) . '" rows="' . esc_attr( $rows ) . '" class="large-text">' . esc_textarea( $value ) . '</textarea>';
			echo '</div>';
		echo '</div>';
	}

	public function format_value( $value, $post_id, $field ) {
		if ( empty( $value ) || ! is_string( $value ) ) {
			return $value;
		}
		$new_lines = isset( $field['new_lines'] ) ? $field['new_lines'] : 'br';
		if ( $new_lines === 'wpautop' ) {
			return ( strpos( $value, '<p>' ) !== false || strpos( $value, '<p ' ) !== false ) ? $value : wpautop( $value );
		} elseif ( $new_lines === 'br' ) {
			return ( strpos( $value, '<br' ) !== false ) ? $value : nl2br( $value );
		}
		return $value;
	}

	public function sanitize( $value, $field ) {
		return sanitize_textarea_field( $value );
	}
}

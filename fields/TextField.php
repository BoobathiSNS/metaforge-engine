<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MetaForge_TextField extends MetaForge_Field_Type {

	public function __construct() {
		$this->name     = 'text';
		$this->label    = 'Text';
		$this->category = 'basic';
	}

	public function render( $field, $value = '', $name = null ) {
		$name = $name ?: "metaforge[{$field['name']}]";

		echo '<div class="mfe-field">';
			echo '<label>' . esc_html( $field['label'] ) . '</label>';
			echo '<div class="mfe-input">';
				echo '<input type="text" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" class="regular-text">';
			echo '</div>';
		echo '</div>';
	}

	public function sanitize( $value, $field ) {
		return sanitize_text_field( $value );
	}
}

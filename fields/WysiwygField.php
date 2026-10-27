<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MetaForge_WysiwygField extends MetaForge_Field_Type {

	public function __construct() {
		$this->name     = 'wysiwyg';
		$this->label    = 'Wysiwyg Editor';
		$this->category = 'content';
	}

	public function render( $field, $value = '', $name = null ) {
		$name      = $name ?: "metaforge[{$field['name']}]";
		$editor_id = 'metaforge_editor_' . substr( md5( $name . microtime() ), 0, 10 );

		echo '<div class="mfe-field mfe-wysiwyg-field">';
			echo '<label>' . esc_html( $field['label'] ) . '</label>';
			echo '<div class="mfe-input">';
				echo '<textarea class="mfe-wysiwyg-textarea" id="' . esc_attr( $editor_id ) . '" name="' . esc_attr( $name ) . '" rows="8">';
				echo esc_textarea( $value );
				echo '</textarea>';
			echo '</div>';
		echo '</div>';
	}

	public function format_value( $value, $post_id, $field ) {
		return wpautop( $value );
	}

	public function sanitize( $value, $field ) {
		return wp_kses_post( $value );
	}
}

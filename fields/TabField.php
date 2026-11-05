<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MetaForge_TabField extends MetaForge_Field_Type {

	public function __construct() {
		$this->name     = 'tab';
		$this->label    = 'Tab Divider';
		$this->category = 'layout';
	}

	public function render( $field, $value = '', $name = null ) {
		$is_endpoint = ! empty( $field['endpoint'] );
		$label       = ! empty( $field['label'] ) ? $field['label'] : 'Tab';
		$slug        = sanitize_title( $field['name'] ?? $label );

		if ( $is_endpoint ) {
			echo '<div class="mfe-field mfe-tab-field-divider mfe-tab-endpoint mfe-tab-hidden-divider" data-type="tab" data-endpoint="1" style="display:none!important;border:none!important;min-height:0!important;height:0!important;padding:0!important;margin:0!important;"></div>';
			return;
		}

		echo '<div class="mfe-field mfe-tab-field-divider" data-type="tab" data-endpoint="0" data-tab-slug="' . esc_attr( $slug ) . '" data-tab-label="' . esc_attr( $label ) . '" style="display:none!important;border:none!important;min-height:0!important;height:0!important;padding:0!important;margin:0!important;">';
		echo '<h4 class="mfe-tab-title">';
		echo '<span class="dashicons dashicons-category"></span> ';
		echo esc_html( $label );
		echo '</h4>';
		echo '</div>';
	}

	public function format_value( $value, $post_id, $field ) {
		return null;
	}

	public function sanitize( $value, $field ) {
		return null;
	}
}

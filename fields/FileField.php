<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MetaForge_FileField extends MetaForge_Field_Type {

	public function __construct() {
		$this->name     = 'file';
		$this->label    = 'File';
		$this->category = 'content';
	}

	public function render( $field, $value = '', $name = null ) {
		$name     = $name ?: "metaforge[{$field['name']}]";
		$file_url = '';
		$filename = '';

		if ( ! empty( $value ) ) {
			$file_url = wp_get_attachment_url( $value );
			$attached = get_attached_file( $value );
			$filename = $attached ? basename( $attached ) : ( get_the_title( $value ) ?: 'Download File' );
		}

		$has_file = ! empty( $file_url );

		echo '<div class="mfe-field mfe-file-field" data-type="file">';
		if ( ! empty( $field['label'] ) ) {
			echo '<label class="mfe-field-label">' . esc_html( $field['label'] ) . '</label>';
		}
		echo '<div class="mfe-input mfe-file-wrap ' . ( $has_file ? 'has-file' : 'is-empty' ) . '">';

		echo '<input type="hidden" name="' . esc_attr( $name ) . '" class="mfe-file-id" value="' . esc_attr( $value ) . '">';

		$preview_hidden = $has_file ? '' : ' mfe-hidden';
		$preview_style  = $has_file ? '' : ' style="display:none;"';
		echo '<div class="mfe-file-preview' . esc_attr( $preview_hidden ) . '"' . $preview_style . '>';
		echo '<span class="dashicons dashicons-media-default mfe-file-icon"></span>';
		echo '<a href="' . esc_url( $file_url ) . '" target="_blank" class="mfe-filename" rel="noopener noreferrer">' . esc_html( $filename ) . '</a>';
		echo '</div>';

		$select_hidden = $has_file ? ' mfe-hidden' : '';
		$select_style  = $has_file ? ' style="display:none;"' : '';
		echo '<button type="button" class="button mfe-select-media' . esc_attr( $select_hidden ) . '"' . $select_style . ' data-title="Select File" data-button="Use File" data-type=""><span class="dashicons dashicons-upload"></span> ' . esc_html__( 'Select File', 'metaforge-engine' ) . '</button>';

		$remove_hidden = $has_file ? '' : ' mfe-hidden';
		$remove_style  = $has_file ? '' : ' style="display:none;"';
		echo '<button type="button" class="button mfe-remove-media' . esc_attr( $remove_hidden ) . '"' . $remove_style . '><span class="dashicons dashicons-no-alt"></span> ' . esc_html__( 'Remove', 'metaforge-engine' ) . '</button>';

		echo '</div>'; // close wrap
		echo '</div>'; // close field
	}

	public function format_value( $value, $post_id, $field ) {
		return metaforge_format_file( $value );
	}

	public function sanitize( $value, $field ) {
		return intval( $value );
	}
}

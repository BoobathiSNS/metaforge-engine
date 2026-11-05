<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MetaForge_LinkField extends MetaForge_Field_Type {

	public function __construct() {
		$this->name     = 'link';
		$this->label    = 'Link';
		$this->category = 'relational';
	}

	public function render( $field, $value = '', $name = null ) {
		$name   = $name ?: "metaforge[{$field['name']}]";
		$url    = is_array( $value ) ? ( $value['url'] ?? '' ) : '';
		$text   = is_array( $value ) ? ( $value['text'] ?? '' ) : '';
		$target = is_array( $value ) ? ( $value['target'] ?? '' ) : '';

		$has_link    = ! empty( $url );
		$display_val = $has_link ? ( $text ?: $url ) : '';

		echo '<div class="mfe-field mfe-link-field" data-name="' . esc_attr( $name ) . '">';
		echo '<label>' . esc_html( $field['label'] ) . '</label>';

		// Hidden fields that actually get saved
		echo '<input type="hidden" name="' . esc_attr( $name ) . '[url]"    class="mfe-link-url"    value="' . esc_attr( $url ) . '">';
		echo '<input type="hidden" name="' . esc_attr( $name ) . '[text]"   class="mfe-link-text"   value="' . esc_attr( $text ) . '">';
		echo '<input type="hidden" name="' . esc_attr( $name ) . '[target]" class="mfe-link-target" value="' . esc_attr( $target ) . '">';

		// Visual display + trigger button
		echo '<div class="mfe-input mfe-link-display">';

		if ( $has_link ) {
			echo '<div class="mfe-link-preview">';
			echo '<span class="dashicons dashicons-admin-links"></span>';
			echo '<span class="mfe-link-label">' . esc_html( $display_val ) . '</span>';
			echo '<a href="' . esc_url( $url ) . '" target="_blank" class="mfe-link-url-text">' . esc_url( $url ) . '</a>';
			echo '<div class="mfe-link-actions">';
			echo '<button type="button" class="mfe-link-select-btn" title="Edit Link"><span class="dashicons dashicons-edit"></span></button>';
			echo '<button type="button" class="mfe-link-remove-btn" title="Remove Link"><span class="dashicons dashicons-no-alt"></span></button>';
			echo '</div>';
			echo '</div>';
		} else {
			echo '<button type="button" class="button mfe-link-select-btn">Select Link</button>';
		}

		echo '</div>'; // .mfe-link-display
		echo '</div>'; // .mfe-field
	}

	public function format_value( $value, $post_id, $field ) {
		if ( is_array( $value ) ) {
			if ( ! isset( $value['title'] ) && isset( $value['text'] ) ) {
				$value['title'] = $value['text'];
			} elseif ( ! isset( $value['text'] ) && isset( $value['title'] ) ) {
				$value['text'] = $value['title'];
			}
			return $value;
		}
		return array(
			'url'    => (string) $value,
			'title'  => '',
			'text'   => '',
			'target' => '',
		);
	}

	public function sanitize( $value, $field ) {
		if ( is_array( $value ) ) {
			return array(
				'url'    => esc_url_raw( $value['url'] ?? '' ),
				'text'   => sanitize_text_field( $value['text'] ?? '' ),
				'target' => sanitize_key( $value['target'] ?? '' ),
			);
		}
		return esc_url_raw( $value );
	}
}

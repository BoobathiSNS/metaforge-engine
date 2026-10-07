<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class MetaForge_Field_Type {
	/**
	 * Unique key for this field type (e.g. 'text', 'textarea', 'repeater')
	 * @var string
	 */
	public $name = '';

	/**
	 * Human-readable label for this field type
	 * @var string
	 */
	public $label = '';

	/**
	 * Category of the field type for grouping (basic, content, choice, relational, layout)
	 * @var string
	 */
	public $category = 'basic';

	/**
	 * Render the field input UI in admin post edit screen or options page.
	 *
	 * @param array  $field The field configuration array.
	 * @param mixed  $value The current value of the field.
	 * @param string $name  The HTML input name attribute override.
	 */
	abstract public function render( $field, $value = '', $name = null );

	/**
	 * Format the raw database value for frontend rendering.
	 *
	 * @param mixed  $value   The raw database value.
	 * @param int    $post_id The post ID associated with the field.
	 * @param array  $field   The field configuration array.
	 * @return mixed
	 */
	public function format_value( $value, $post_id, $field ) {
		return $value;
	}

	/**
	 * Sanitize the field value before saving to the database.
	 *
	 * @param mixed $value The raw input value.
	 * @param array $field The field configuration array.
	 * @return mixed
	 */
	public function sanitize( $value, $field ) {
		return sanitize_text_field( $value );
	}
}

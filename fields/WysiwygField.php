<?php

if (!defined('ABSPATH')) {
	exit;
}

class MetaForge_WysiwygField extends MetaForge_Field_Type
{

	public function __construct()
	{
		$this->name = 'wysiwyg';
		$this->label = 'Wysiwyg Editor';
		$this->category = 'content';
	}

	public function render($field, $value = '', $name = null)
	{
		$field_name   = isset($field['name']) ? (string) $field['name'] : '';
		$name         = $name ?: "metaforge[{$field_name}]";
		$editor_id    = function_exists('wp_unique_id') ? wp_unique_id('metaforge_editor_') : uniqid('metaforge_editor_');
		$raw_value    = is_array($value) ? '' : (string) $value;
		$instructions = !empty($field['instructions']) ? $field['instructions'] : '';

		echo '<div class="mfe-field mfe-wysiwyg-field" data-name="' . esc_attr($field_name) . '">';
		if (!empty($field['label'])) {
			echo '<label class="mfe-field-label" for="' . esc_attr($editor_id) . '">' . esc_html($field['label']) . '</label>';
		}
		echo '<div class="mfe-input">';
		echo '<textarea class="mfe-wysiwyg-textarea" id="' . esc_attr($editor_id) . '" name="' . esc_attr($name) . '" rows="8">';
		echo esc_textarea($raw_value);
		echo '</textarea>';
		if (!empty($instructions)) {
			echo '<p class="mfe-field-instructions">' . esc_html($instructions) . '</p>';
		}
		echo '</div>';
		echo '</div>';
	}

	public function format_value($value, $post_id, $field)
	{
		if (!is_string($value) || $value === '') {
			return is_scalar($value) ? (string) $value : '';
		}
		return wpautop($value);
	}

	/**
	 * Return expanded post KSES allowed tags preserving span attributes when unfiltered_html is absent.
	 *
	 * @return array
	 */
	public static function get_allowed_html()
	{
		$allowed_html = wp_kses_allowed_html('post');
		$span_allowed = isset($allowed_html['span']) && is_array($allowed_html['span']) ? $allowed_html['span'] : array();
		$allowed_html['span'] = array_merge(
			$span_allowed,
			array(
				'class'            => true,
				'id'               => true,
				'style'            => true,
				'title'            => true,
				'role'             => true,
				'dir'              => true,
				'lang'             => true,
				'xml:lang'         => true,
				'tabindex'         => true,
				'itemprop'         => true,
				'data-*'           => true,
				'aria-hidden'      => true,
				'aria-label'       => true,
				'aria-describedby' => true,
			)
		);
		return $allowed_html;
	}

	public function sanitize($value, $field)
	{
		if (is_array($value)) {
			return '';
		}
		$value = (string) $value;
		if (current_user_can('unfiltered_html')) {
			return $value;
		}
		return wp_kses($value, self::get_allowed_html());
	}
}

<?php
if (!defined('ABSPATH')) {
	exit;
}

class MetaForge_TabField extends MetaForge_Field_Type
{

	public function __construct()
	{
		$this->name = 'tab';
		$this->label = 'Tab';
		$this->category = 'layout';
	}

	public function render($field, $value = '', $name = null)
	{
		$has_subfields = !empty($field['sub_fields']) && is_array($field['sub_fields']);
		$is_pure_endpoint = !empty($field['endpoint']) && !$has_subfields;
		$label = !empty($field['label']) ? $field['label'] : 'Tab';
		$slug = sanitize_title($field['name'] ?? $label);

		if ($is_pure_endpoint) {
			echo '<div class="mfe-field mfe-tab-field-divider mfe-tab-endpoint mfe-tab-hidden-divider" data-type="tab" data-endpoint="1" style="display:none!important;border:none!important;min-height:0!important;height:0!important;padding:0!important;margin:0!important;"></div>';
			return;
		}

		echo '<div class="mfe-field mfe-tab-field-divider" data-type="tab" data-endpoint="0" data-tab-slug="' . esc_attr($slug) . '" data-tab-label="' . esc_attr($label) . '" style="display:none!important;border:none!important;min-height:0!important;height:0!important;padding:0!important;margin:0!important;">';
		echo '<h4 class="mfe-tab-title">';
		echo '<span class="dashicons dashicons-category"></span> ';
		echo esc_html($label);
		echo '</h4>';
		echo '</div>';
	}

	public function format_value($value, $post_id, $field)
	{
		$tab_label = !empty($field['label']) ? $field['label'] : ($field['name'] ?? 'Tab');
		$tab_slug  = sanitize_title($field['name'] ?? $tab_label);

		if (!empty($field['sub_fields']) && is_array($field['sub_fields'])) {
			$data = array(
				'tab_title' => $tab_label,
				'tab_label' => $tab_label,
				'tab_name'  => $tab_slug,
			);
			foreach ($field['sub_fields'] as $sub_field) {
				$sub_key = $sub_field['name'] ?? '';
				if (!$sub_key) {
					continue;
				}
				if (is_array($value) && array_key_exists($sub_key, $value)) {
					$sub_val = $value[$sub_key];
					$data[$sub_key] = function_exists('metaforge_format_value')
						? metaforge_format_value($sub_val, $sub_field)
						: $sub_val;
				} else {
					$data[$sub_key] = function_exists('metaforge_get_field') ? metaforge_get_field($sub_key, $post_id) : null;
				}
			}
			return $data;
		}

		// If queried directly as a layout divider, return tab title details
		return array(
			'tab_title' => $tab_label,
			'tab_label' => $tab_label,
			'tab_name'  => $tab_slug,
			'title'     => $tab_label,
		);
	}

	public function sanitize($value, $field)
	{
		if (!empty($field['sub_fields']) && is_array($field['sub_fields'])) {
			if (!is_array($value)) {
				return array();
			}
			$clean = array();
			foreach ($field['sub_fields'] as $sub) {
				$sub_key = $sub['name'] ?? '';
				if (!$sub_key) {
					continue;
				}
				$sub_val = $value[$sub_key] ?? null;
				$sub_type = $sub['type'] ?? 'text';
				$instance = MetaForge_Field_Registry::get_field_type($sub_type);
				if (!$instance) {
					$pro_class = 'MetaForge_' . str_replace(' ', '', ucwords(str_replace('_', ' ', $sub_type))) . 'Field';
					if (class_exists($pro_class)) {
						$instance = new $pro_class();
					}
				}
				if ($instance) {
					$clean[$sub_key] = $instance->sanitize($sub_val, $sub);
				} elseif ($sub_val === null) {
					$is_multi_user = ($sub_type === 'user') && (!empty($sub['multiple']) || in_array($sub['appearance'] ?? '', array('multi_select', 'checkbox'), true));
					if (in_array($sub_type, array('checkbox', 'repeater', 'flexible_content', 'gallery', 'group'), true) || $is_multi_user) {
						$clean[$sub_key] = array();
					} elseif ($sub_type === 'true_false') {
						$clean[$sub_key] = '0';
					} elseif ($sub_type === 'user') {
						$clean[$sub_key] = 0;
					} else {
						$clean[$sub_key] = '';
					}
				} else {
					$clean[$sub_key] = is_array($sub_val) ? map_deep($sub_val, 'sanitize_text_field') : sanitize_text_field((string) $sub_val);
				}
			}
			return $clean;
		}
		return null;
	}
}

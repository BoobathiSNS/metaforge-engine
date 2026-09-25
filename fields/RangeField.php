<?php
if (!defined('ABSPATH')) exit;

class MetaForge_RangeField extends MetaForge_Field_Type {

    public function __construct() {
        $this->name     = 'range';
        $this->label    = 'Range / Slider';
        $this->category = 'basic';
    }

    public function render($field, $value = '', $name = null) {
        $name = $name ?: "metaforge[{$field['name']}]";
        $min  = isset($field['min']) && $field['min'] !== '' ? floatval($field['min']) : 0;
        $max  = isset($field['max']) && $field['max'] !== '' ? floatval($field['max']) : 100;
        $step = isset($field['step']) && $field['step'] !== '' ? floatval($field['step']) : 1;
        $unit = $field['unit'] ?? 'px';

        $val  = ($value !== '' && $value !== null) ? floatval($value) : $min;

        echo '<div class="mfe-field mfe-range-wrap" data-name="' . esc_attr($name) . '">';
        echo '<label>' . esc_html($field['label']) . '</label>';
        echo '<div class="mfe-input mfe-range-input">';
        echo '<input type="range" name="' . esc_attr($name) . '" min="' . esc_attr($min) . '" max="' . esc_attr($max) . '" step="' . esc_attr($step) . '" value="' . esc_attr($val) . '" class="mfe-range-slider" oninput="this.nextElementSibling.querySelector(\'.mfe-range-num\').textContent=this.value;">';
        echo '<span class="mfe-range-badge">';
        echo '<span class="mfe-range-num">' . esc_html($val) . '</span>' . esc_html($unit);
        echo '</span>';
        echo '</div>';
        echo '</div>';
    }

    public function format_value($value, $post_id, $field) {
        if (is_numeric($value)) {
            return strpos((string)$value, '.') !== false ? floatval($value) : intval($value);
        }
        return 0;
    }

    public function sanitize($value, $field) {
        return is_numeric($value) ? floatval($value) : 0;
    }
}

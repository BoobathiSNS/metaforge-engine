<?php
if (!defined('ABSPATH')) exit;

class MetaForge_ColorPickerField extends MetaForge_Field_Type {

    public function __construct() {
        $this->name     = 'color_picker';
        $this->label    = 'Color Picker';
        $this->category = 'basic';
    }

    public function render($field, $value = '', $name = null) {
        $name  = $name ?: "metaforge[{$field['name']}]";
        $value = $value ?: '#ffffff';

        echo '<div class="mfe-field mfe-color-picker-field" data-name="' . esc_attr($field['name']) . '">';
        echo '<label>' . esc_html($field['label']) . '</label>';
        echo '<div class="mfe-input mfe-color-wrap">';
        echo '<input type="color" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '" class="mfe-color-input">';
        echo '<input type="text" class="mfe-color-text" value="' . esc_attr($value) . '" placeholder="#ffffff" data-target="' . esc_attr($name) . '">';
        echo '</div>';
        echo '</div>';
    }

    public function sanitize($value, $field) {
        if (preg_match('/^#[a-fA-F0-9]{6}$/', $value) || preg_match('/^#[a-fA-F0-9]{3}$/', $value)) {
            return $value;
        }
        return '#ffffff';
    }
}

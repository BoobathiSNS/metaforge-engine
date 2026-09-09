<?php
if (!defined('ABSPATH')) exit;

class MFE_ColorPickerField extends MFE_Field_Type {

    public function __construct() {
        $this->name     = 'color_picker';
        $this->label    = 'Color Picker';
        $this->category = 'basic';
    }

    public function render($field, $value = '', $name = null) {
        $name  = $name ?: "mfe[{$field['name']}]";
        $value = $value ?: '#ffffff';

        echo '<div class="mfe-field mfe-color-picker-field" data-name="' . esc_attr($field['name']) . '">';
        echo '<label>' . esc_html($field['label']) . '</label>';
        echo '<div class="mfe-input mfe-color-wrap" style="display:inline-flex;align-items:center;gap:8px;background:#f8fafc;padding:6px 10px;border:1px solid #cbd5e1;border-radius:8px;">';
        echo '<input type="color" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '" class="mfe-color-input" style="width:36px;height:36px;padding:0;border:1px solid #94a3b8;border-radius:6px;cursor:pointer;background:none;">';
        echo '<input type="text" class="mfe-color-text" value="' . esc_attr($value) . '" placeholder="#ffffff" style="width:90px;padding:6px 8px;border:1px solid #cbd5e1;border-radius:6px;font-size:13px;font-family:monospace;background:#fff;" data-target="' . esc_attr($name) . '">';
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

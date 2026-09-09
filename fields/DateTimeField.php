<?php

if (!defined('ABSPATH')) exit;

class MFE_DateTimeField extends MFE_Field_Type {

    public function __construct() {
        $this->name     = 'date_time';
        $this->label    = 'Date / Time Picker';
        $this->category = 'basic';
    }

    public function render($field, $value = '', $name = null) {
        $name = $name ?: "mfe[{$field['name']}]";
        
        echo '<div class="mfe-field">';
            echo '<label>' . esc_html($field['label']) . '</label>';
            echo '<div class="mfe-input">';
                echo '<input type="datetime-local" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '" class="mfe-datetime-input" style="max-width:260px; height:32px; border-radius:6px; border:1px solid #d1d5db; padding:0 8px; font-size:13px;">';
            echo '</div>';
        echo '</div>';
    }

    public function sanitize($value, $field) {
        return sanitize_text_field($value);
    }
}

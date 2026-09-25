<?php

if (!defined('ABSPATH')) exit;

class MetaForge_DateTimeField extends MetaForge_Field_Type {

    public function __construct() {
        $this->name     = 'date_time';
        $this->label    = 'Date / Time Picker';
        $this->category = 'basic';
    }

    public function render($field, $value = '', $name = null) {
        $name = $name ?: "metaforge[{$field['name']}]";
        
        echo '<div class="mfe-field">';
            echo '<label>' . esc_html($field['label']) . '</label>';
            echo '<div class="mfe-input">';
                echo '<input type="datetime-local" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '" class="mfe-datetime-input">';
            echo '</div>';
        echo '</div>';
    }

    public function sanitize($value, $field) {
        return sanitize_text_field($value);
    }
}

<?php

if (!defined('ABSPATH')) exit;

class MetaForge_TrueFalseField extends MetaForge_Field_Type {

    public function __construct() {
        $this->name     = 'true_false';
        $this->label    = 'True / False';
        $this->category = 'choice';
    }

    public function render($field, $value = '', $name = null) {
        $name       = $name ?: "metaforge[{$field['name']}]";
        $is_checked = !empty($value) ? 'checked' : '';
        $field_label = esc_html($field['label']);
        $ui_label    = esc_html($field['ui_label'] ?? ($is_checked ? 'Yes' : 'No'));

        echo '<div class="mfe-field">';
            echo '<label>' . esc_html($field_label) . '</label>';
            echo '<div class="mfe-input">';
                // Hidden input ensures "0" is sent if unchecked
                echo '<input type="hidden" name="' . esc_attr($name) . '" value="0">';
                echo '<label class="mfe-toggle-switch">';
                    echo '<input type="checkbox" name="' . esc_attr($name) . '" value="1" ' . checked(!empty($value), true, false) . ' class="mfe-toggle-checkbox">';
                    echo '<span class="mfe-toggle-track"><span class="mfe-toggle-thumb"></span></span>';
                    echo '<span class="mfe-toggle-label">' . esc_html($field_label) . '</span>';
                echo '</label>';
            echo '</div>';
        echo '</div>';
    }


    public function format_value($value, $post_id, $field) {
        return (bool) $value;
    }

    public function sanitize($value, $field) {
        return !empty($value) ? 1 : 0;
    }
}

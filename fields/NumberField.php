<?php

if (!defined('ABSPATH')) exit;

class MFE_NumberField extends MFE_Field_Type {

    public function __construct() {
        $this->name     = 'number';
        $this->label    = 'Number';
        $this->category = 'basic';
    }

    public function render($field, $value = '', $name = null) {
        $name        = $name ?: "mfe[{$field['name']}]";
        $placeholder = $field['placeholder'] ?? '';
        $min         = isset($field['min']) && $field['min'] !== '' ? ' min="' . esc_attr($field['min']) . '"' : ' min="-1"';
        $max         = isset($field['max']) && $field['max'] !== '' ? ' max="' . esc_attr($field['max']) . '"' : '';
        $step        = isset($field['step']) && $field['step'] !== '' ? ' step="' . esc_attr($field['step']) . '"' : '';
        $val         = ($value !== '' && $value !== null) ? $value : ($field['default_value'] ?? '');

        echo '<div class="mfe-field mfe-field-number">';
            echo '<label class="mfe-field-label">' . esc_html($field['label']) . '</label>';
            echo '<div class="mfe-input">';
                echo '<input type="number" name="' . esc_attr($name) . '" value="' . esc_attr($val) . '" class="regular-text mfe-number-input"' . $min . $max . $step . ' placeholder="' . esc_attr($placeholder) . '" style="width:100%; max-width:240px;">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo '</div>';
        echo '</div>';
    }

    public function sanitize($value, $field) {
        if ($value === '' || $value === null) {
            return '';
        }
        return is_numeric($value) ? (float)$value : sanitize_text_field($value);
    }
}

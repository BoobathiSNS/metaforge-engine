<?php

if (!defined('ABSPATH')) exit;

class MFE_CheckboxField extends MFE_Field_Type {

    public function __construct() {
        $this->name     = 'checkbox';
        $this->label    = 'Checkbox';
        $this->category = 'choice';
    }

    public function render($field, $value = '', $name = null) {
        $name = $name ?: "mfe[{$field['name']}]";
        // $value could be an array of selected keys if saved previously
        $selected_values = is_array($value) ? $value : (array) $value;
    
        echo '<div class="mfe-field">';
            echo '<label>' . esc_html($field['label']) . '</label>';
            echo '<div class="mfe-input mfe-checkbox-group">';
                
                if (!empty($field['options']) && is_array($field['options'])) {
                    foreach ($field['options'] as $key => $label) {
                        $display_label = ($key === $label || (strpos($label, '_') !== false && strpos($label, ' ') === false))
                            ? ucwords(str_replace('_', ' ', $label))
                            : $label;
                        $is_checked = in_array((string)$key, $selected_values, true) ? 'checked' : '';
                        
                        // name is an array because Checkboxes accept multiple selections
                        $layout = isset($field['layout']) ? $field['layout'] : 'vertical';
                        $label_style = ($layout === 'horizontal') ? 'display: inline-block; margin-right: 15px; margin-bottom: 5px;' : 'display: block; margin-bottom: 5px;';
                        
                        echo '<label style="' . esc_attr($label_style) . '">';
                        echo '<input type="checkbox" name="' . esc_attr($name) . '[]" value="' . esc_attr($key) . '" ' . checked(!empty($is_checked), true, false) . '> ';
                        echo esc_html($display_label);
                        echo '</label>';
                    }
                } else {
                    echo '<em>No options configured.</em>';
                }

            echo '</div>';
        echo '</div>';
    }

    public function format_value($value, $post_id, $field) {
        if (is_array($value)) return $value;
        return ($value !== '' && $value !== null) ? [$value] : [];
    }

    public function sanitize($value, $field) {
        if (is_array($value)) {
            return array_map('sanitize_text_field', $value);
        }
        return sanitize_text_field($value);
    }
}

<?php

if (!defined('ABSPATH')) exit;

class MFE_RadioField extends MFE_Field_Type {

    public function __construct() {
        $this->name     = 'radio';
        $this->label    = 'Radio Button';
        $this->category = 'choice';
    }

    public function render($field, $value = '', $name = null) {
        $name = $name ?: "mfe[{$field['name']}]";
    
        echo '<div class="mfe-field">';
            echo '<label>' . esc_html($field['label']) . '</label>';
            echo '<div class="mfe-input mfe-radio-group">';
                
                if (!empty($field['options']) && is_array($field['options'])) {
                    foreach ($field['options'] as $key => $label) {
                        $display_label = ($key === $label || (strpos($label, '_') !== false && strpos($label, ' ') === false))
                            ? ucwords(str_replace('_', ' ', $label))
                            : $label;
                        $is_checked = ($value === (string)$key) ? 'checked' : '';
                        
                        $layout = isset($field['layout']) ? $field['layout'] : 'vertical';
                        $label_style = ($layout === 'horizontal') ? 'display: inline-block; margin-right: 15px; margin-bottom: 5px;' : 'display: block; margin-bottom: 5px;';
                        
                        echo '<label style="' . esc_attr($label_style) . '">';
                        echo '<input type="radio" name="' . esc_attr($name) . '" value="' . esc_attr($key) . '" ' . checked(!empty($is_checked), true, false) . '> ';
                        echo esc_html($display_label);
                        echo '</label>';
                    }
                } else {
                    echo '<em>No options configured.</em>';
                }

            echo '</div>';
        echo '</div>';
    }
}

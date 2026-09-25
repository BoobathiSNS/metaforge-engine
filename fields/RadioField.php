<?php

if (!defined('ABSPATH')) exit;

class MetaForge_RadioField extends MetaForge_Field_Type {

    public function __construct() {
        $this->name     = 'radio';
        $this->label    = 'Radio Button';
        $this->category = 'choice';
    }

    public function render($field, $value = '', $name = null) {
        $name = $name ?: "metaforge[{$field['name']}]";
    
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
                        $label_class = ($layout === 'horizontal') ? 'mfe-choice-layout-horizontal' : 'mfe-choice-layout-vertical';
                        
                        echo '<label class="' . esc_attr($label_class) . '">';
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

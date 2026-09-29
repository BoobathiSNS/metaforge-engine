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
    
        $layout      = isset($field['layout']) ? $field['layout'] : 'vertical';
        $group_class = ( $layout === 'horizontal' ) ? 'mfe-choice-layout-horizontal' : 'mfe-choice-layout-vertical';

        echo '<div class="mfe-field">';
            echo '<label>' . esc_html($field['label']) . '</label>';
            echo '<div class="mfe-input mfe-radio-group ' . esc_attr($group_class) . '">';

                if (!empty($field['options']) && is_array($field['options'])) {
                    foreach ($field['options'] as $key => $label) {
                        $display_label = ($key === $label || (strpos($label, '_') !== false && strpos($label, ' ') === false))
                            ? ucwords(str_replace('_', ' ', $label))
                            : $label;
                        $is_checked = ($value === (string)$key) ? 'checked' : '';

                        echo '<label>';
                        echo '<input type="radio" name="' . esc_attr($name) . '" value="' . esc_attr($key) . '" ' . checked(!empty($is_checked), true, false) . '>';
                        echo '<span>' . esc_html($display_label) . '</span>';
                        echo '</label>';
                    }
                } else {
                    echo '<em>No options configured.</em>';
                }

            echo '</div>';
        echo '</div>';
    }
}

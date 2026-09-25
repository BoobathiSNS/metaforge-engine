<?php

if (!defined('ABSPATH')) exit;

class MetaForge_SelectField extends MetaForge_Field_Type {

    public function __construct() {
        $this->name     = 'select';
        $this->label    = 'Select';
        $this->category = 'choice';
    }

    public function render($field, $value = '', $name = null) {
        $name = $name ?: "metaforge[{$field['name']}]";
        $appearance = $field['appearance'] ?? 'select';

        // Backward compatibility for the old 'multiple' toggle
        if (isset($field['multiple']) && empty($field['appearance'])) {
            $appearance = !empty($field['multiple']) ? 'multi_select' : 'select';
        }

        $is_multiple = in_array($appearance, ['checkbox', 'multi_select']);
        $name_attr = $is_multiple ? $name . '[]' : $name;
        $val_array = is_array($value) ? $value : (array) $value;
    
        echo '<div class="mfe-field">';
            echo '<label>' . esc_html($field['label']) . '</label>';
            echo '<div class="mfe-input">';

                if ($appearance === 'checkbox' || $appearance === 'radio') {
                    $list_class = $appearance === 'checkbox' ? 'mfe-choice-list mfe-checkbox-list' : 'mfe-choice-list mfe-radio-list';
                    echo '<div class="' . esc_attr($list_class) . '">';
                    $type = $appearance === 'checkbox' ? 'checkbox' : 'radio';
                    foreach ($field['options'] as $key => $label) {
                        $is_selected = in_array($key, $val_array);
                        echo '<label>';
                        echo '<input type="' . esc_attr($type) . '" name="' . esc_attr($name_attr) . '" value="' . esc_attr($key) . '" ' . checked($is_selected, true, false) . '>';
                        echo '<span>' . esc_html($label) . '</span>';
                        echo '</label>';
                    }
                    echo '</div>';
                } else {
                    $placeholder = '— Select ' . esc_html($field['label']) . ' —';
                    if ($appearance === 'multi_select') {
                        echo '<select name="' . esc_attr($name_attr) . '" multiple="multiple" class="mfe-select2" data-placeholder="' . esc_attr($placeholder) . '">';
                    } else {
                        echo '<select name="' . esc_attr($name_attr) . '" class="mfe-select2" data-placeholder="' . esc_attr($placeholder) . '">';
                        echo '<option value="">' . esc_html($placeholder) . '</option>';
                    }
                    foreach ($field['options'] as $key => $label) {
                        $display_label = ($key === $label || (strpos($label, '_') !== false && strpos($label, ' ') === false))
                            ? ucwords(str_replace('_', ' ', $label))
                            : $label;
                        $is_selected = in_array($key, $val_array);
                        echo '<option value="' . esc_attr($key) . '" ' . ($is_selected ? 'selected="selected"' : '') . '>' . esc_html($display_label) . '</option>';
                    }
                    echo '</select>';
                }
    
            echo '</div>';
        echo '</div>';
    }

    public function sanitize($value, $field) {
        if (is_array($value)) {
            return array_map('sanitize_text_field', $value);
        }
        return sanitize_text_field($value);
    }
}
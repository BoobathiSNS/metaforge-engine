<?php

if (!defined('ABSPATH')) exit;

class MetaForge_GroupField extends MetaForge_Field_Type {

    public function __construct() {
        $this->name     = 'group';
        $this->label    = 'Group';
        $this->category = 'layout';
    }

    public function render($field, $value = [], $name = null) {
        $is_subfield = ($name !== null && substr_count($name, '[') > 1);
        $name = $name ?: "metaforge[{$field['name']}]";
        $sub_fields = $field['sub_fields'] ?? [];
        $sub_layout = $field['sub_layout'] ?? 'block';

        if (!$is_subfield) {
            echo '<div class="mfe-field mfe-field-group">';
            if (!empty($field['label'])) {
                echo '<label class="mfe-field-label">' . esc_html($field['label']) . '</label>';
            }
            echo '<div class="mfe-input">';
        }

        echo '<div class="mfe-group mfe-group-wrap mfe-layout-' . esc_attr($sub_layout) . '" data-field="'.esc_attr($field['name']).'">';
        
        if ($sub_layout === 'table') {
            if (!empty($sub_fields)) {
                echo '<div class="mfe-group-table-header mfe-table-header">';
                foreach ($sub_fields as $sub_field) {
                    echo '<div class="mfe-table-col">' . esc_html($sub_field['label'] ?? $sub_field['name']) . '</div>';
                }
                echo '</div>';
            }
            echo '<div class="mfe-group-table-row mfe-repeater-table-row">';
            echo '<div class="mfe-repeater-row-fields">';
            foreach ($sub_fields as $sub_field) {
                $sub_name = $sub_field['name'];
                $sub_value = isset($value[$sub_name]) ? $value[$sub_name] : '';
                echo '<div class="mfe-table-cell-field">';
                MetaForge_FieldManager::render_field($sub_field, $sub_value, "{$name}[{$sub_name}]");
                echo '</div>';
            }
            echo '</div>';
            echo '</div>';
            
        } else if ($sub_layout === 'row') {
            echo '<div class="mfe-group-row-fields mfe-repeater-row-fields">';
            foreach ($sub_fields as $sub_field) {
                $sub_name = $sub_field['name'];
                $sub_value = isset($value[$sub_name]) ? $value[$sub_name] : '';
                echo '<div class="mfe-row-cell-field">';
                MetaForge_FieldManager::render_field($sub_field, $sub_value, "{$name}[{$sub_name}]");
                echo '</div>';
            }
            echo '</div>';
            
        } else {
            // Block layout
            echo '<div class="mfe-group-block-fields mfe-repeater-row-fields">';
            foreach ($sub_fields as $sub_field) {
                $sub_name = $sub_field['name'];
                $sub_value = isset($value[$sub_name]) ? $value[$sub_name] : '';
                MetaForge_FieldManager::render_field($sub_field, $sub_value, "{$name}[{$sub_name}]");
            }
            echo '</div>';
        }
        
        echo '</div>';

        if (!$is_subfield) {
            echo '</div>';
            echo '</div>';
        }
    }

    public function format_value($value, $post_id, $field) {
        return metaforge_format_group_value($value, $field['sub_fields'] ?? []);
    }

    public function sanitize($value, $field) {
        if (!is_array($value)) return [];
        $sanitized = [];
        $sub_fields = $field['sub_fields'] ?? [];
        foreach ($sub_fields as $sub) {
            $sub_key = $sub['name'];
            if (isset($value[$sub_key])) {
                $sub_type = $sub['type'] ?? 'text';
                $registry_instance = MetaForge_Field_Registry::get_field_type($sub_type);
                if ($registry_instance) {
                    $sanitized[$sub_key] = $registry_instance->sanitize($value[$sub_key], $sub);
                } else {
                    $sanitized[$sub_key] = sanitize_text_field($value[$sub_key]);
                }
            }
        }
        return $sanitized;
    }
}

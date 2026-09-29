<?php

if (!defined('ABSPATH')) exit;

class MetaForge_TextareaField extends MetaForge_Field_Type {

    public function __construct() {
        $this->name     = 'textarea';
        $this->label    = 'Textarea';
        $this->category = 'basic';
    }

    public function render($field, $value = '', $name = null) {
        $name        = $name ?: "metaforge[{$field['name']}]";
        $allow_embed = !empty($field['allow_embed']);
        $rows        = !empty($field['rows']) ? intval($field['rows']) : 4;
        $uid         = 'metaforge_embed_' . substr(md5($name), 0, 8);
    
        echo '<div class="mfe-field">';
            echo '<label>' . esc_html($field['label']) . '</label>';
            echo '<div class="mfe-input">';
                echo '<div class="mfe-embed-wrap" data-uid="' . esc_attr($uid) . '">';
                    echo '<textarea name="' . esc_attr($name) . '" id="' . esc_attr($uid) . '" class="' . ($allow_embed ? 'mfe-embed-code-textarea' : '') . '" rows="' . esc_attr($rows) . '">' . esc_textarea($value) . '</textarea>';
                    if ($allow_embed) {
                        echo '<button type="button" class="button mfe-insert-code-btn" data-target="' . esc_attr($uid) . '"><span class="dashicons dashicons-editor-code"></span> <span class="mfe-btn-text">Insert Code</span></button>';
                    }
                echo '</div>';
            echo '</div>';
        echo '</div>';
    }

    public function format_value($value, $post_id, $field) {
        if (empty($value) || !is_string($value)) {
            return $value;
        }
        $new_lines = $field['new_lines'] ?? 'br';
        if ($new_lines === 'wpautop') {
            return wpautop($value);
        } elseif ($new_lines === 'br') {
            return nl2br($value);
        }
        return $value;
    }

    public function sanitize($value, $field) {
        if (!empty($field['allow_embed'])) {
            return self::sanitize_embed_value($value);
        }
        return sanitize_textarea_field($value);
    }
}
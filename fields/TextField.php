<?php

if (!defined('ABSPATH')) exit;

class MetaForge_TextField extends MetaForge_Field_Type {

    public function __construct() {
        $this->name     = 'text';
        $this->label    = 'Text';
        $this->category = 'basic';
    }

    public function render($field, $value = '', $name = null) {
        $name       = $name ?: "metaforge[{$field['name']}]";
        $allow_embed = !empty($field['allow_embed']);
    
        echo '<div class="mfe-field">';
            echo '<label>' . esc_html($field['label']) . '</label>';
            echo '<div class="mfe-input">';
            if ($allow_embed) {
                // Embed-code mode: use a textarea so raw HTML/iframes can be stored,
                // plus a button that opens the code-insert modal.
                $uid = 'metaforge_embed_' . substr(md5($name), 0, 8);
                echo '<div class="mfe-embed-wrap" data-uid="' . esc_attr($uid) . '">';
                    echo '<textarea name="' . esc_attr($name) . '" id="' . esc_attr($uid) . '" class="mfe-embed-code-textarea" rows="3" placeholder="Paste embed / iframe code here...">' . esc_textarea($value) . '</textarea>';
                    echo '<button type="button" class="button mfe-insert-code-btn" data-target="' . esc_attr($uid) . '"><span class="dashicons dashicons-editor-code"></span> <span class="mfe-btn-text">Insert Code</span></button>';
                echo '</div>';
            } else {
                echo '<input type="text" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '" class="regular-text">';
            }
            echo '</div>';
        echo '</div>';
    }

    public function sanitize($value, $field) {
        if (!empty($field['allow_embed'])) {
            return self::sanitize_embed_value($value);
        }
        return sanitize_text_field($value);
    }
}
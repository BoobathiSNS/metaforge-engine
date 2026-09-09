<?php

if (!defined('ABSPATH')) exit;

class MFE_WysiwygField extends MFE_Field_Type {

    public function __construct() {
        $this->name     = 'wysiwyg';
        $this->label    = 'Wysiwyg Editor';
        $this->category = 'content';
    }

    public function render($field, $value = '', $name = null) {
        $name        = $name ?: "mfe[{$field['name']}]";
        $allow_embed = !empty($field['allow_embed']);
        $editor_id = 'mfe_editor_' . substr(md5($name . microtime()), 0, 10);
    
        echo '<div class="mfe-field mfe-wysiwyg-field" data-allow-embed="' . ($allow_embed ? '1' : '0') . '">';
            echo '<label>' . esc_html($field['label']) . '</label>';
            echo '<div class="mfe-input">';

            if ($allow_embed) {
                echo '<div class="mfe-wysiwyg-embed-toolbar" style="margin-bottom:6px;">';
                    echo '<button type="button" class="button button-small mfe-insert-code-btn mfe-insert-code-wysiwyg" data-editor="' . esc_attr($editor_id) . '">';
                        echo '<span class="dashicons dashicons-editor-code" style="font-size:14px;width:14px;height:14px;vertical-align:middle;"></span> Insert Embed Code';
                    echo '</button>';
                echo '</div>';
            }

            echo '<textarea class="mfe-wysiwyg-textarea" id="' . esc_attr($editor_id) . '" name="' . esc_attr($name) . '" rows="8" style="width:100%;">';
            echo esc_textarea($value);
            echo '</textarea>';

            echo '</div>';
        echo '</div>';
    }

    public function format_value($value, $post_id, $field) {
        return wpautop($value);
    }

    public function sanitize($value, $field) {
        if (!empty($field['allow_embed'])) {
            return self::sanitize_embed_value($value);
        }
        return wp_kses_post($value);
    }
}

<?php

if (!defined('ABSPATH')) exit;

class MFE_OembedField extends MFE_Field_Type {

    public function __construct() {
        $this->name     = 'oembed';
        $this->label    = 'oEmbed Field';
        $this->category = 'content';
    }

    public function render($field, $value = '', $name = null) {
        $name = $name ?: "mfe[{$field['name']}]";
        $embed_html = '';
        if (!empty($value)) {
            $embed_html = wp_oembed_get($value);
            if (!$embed_html) {
                $embed_html = '<div class="mfe-oembed-error" style="color:#ef4444; font-size:12px;">oEmbed preview not available or invalid URL.</div>';
            }
        }

        echo '<div class="mfe-field mfe-oembed-field">';
            echo '<label>' . esc_html($field['label']) . '</label>';
            echo '<div class="mfe-input">';
                echo '<input type="url" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '" class="mfe-oembed-input regular-text" placeholder="e.g. https://www.youtube.com/watch?v=dQw4w9WgXcQ" style="width:100%; max-width:500px;">';
                echo '<div class="mfe-oembed-preview" style="margin-top:10px; background:#f9fafb; border:1px solid #e5e7eb; border-radius:8px; padding:10px; max-width:500px; display:' . ($value ? 'block' : 'none') . ';">';
                    echo $embed_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                echo '</div>';
            echo '</div>';
        echo '</div>';
    }

    public function format_value($value, $post_id, $field) {
        return $value ? (wp_oembed_get($value) ?: $value) : '';
    }

    public function sanitize($value, $field) {
        return esc_url_raw($value);
    }
}

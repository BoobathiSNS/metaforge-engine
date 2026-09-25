<?php

if (!defined('ABSPATH')) exit;

class MetaForge_OembedField extends MetaForge_Field_Type {

    public function __construct() {
        $this->name     = 'oembed';
        $this->label    = 'oEmbed Field';
        $this->category = 'content';
    }

    public function render($field, $value = '', $name = null) {
        $name = $name ?: "metaforge[{$field['name']}]";
        $embed_html = '';
        if (!empty($value)) {
            $embed_html = wp_oembed_get($value);
            if (!$embed_html) {
                $embed_html = '<div class="mfe-oembed-error">oEmbed preview not available or invalid URL.</div>';
            }
        }

        echo '<div class="mfe-field mfe-oembed-field">';
            echo '<label>' . esc_html($field['label']) . '</label>';
            echo '<div class="mfe-input">';
                echo '<input type="url" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '" class="mfe-oembed-input regular-text" placeholder="e.g. https://www.youtube.com/watch?v=dQw4w9WgXcQ">';
                $preview_hidden = empty($value) ? ' mfe-hidden' : '';
                echo '<div class="mfe-oembed-preview' . esc_attr($preview_hidden) . '">';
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

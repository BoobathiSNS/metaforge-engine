<?php
if (!defined('ABSPATH')) exit;

class MetaForge_ImageField extends MetaForge_Field_Type {

    public function __construct() {
        $this->name     = 'image';
        $this->label    = 'Image';
        $this->category = 'content';
    }

    public function render($field, $value = '', $name = null) {
        $name          = $name ?: "metaforge[{$field['name']}]";
        $attachment_id = !empty($value) ? intval($value) : '';
        // Fetch 'medium' size instead of 'thumbnail' to prevent WP from hard-cropping logos/banners
        $image_url     = $attachment_id ? wp_get_attachment_image_url($attachment_id, 'medium') : '';
        // Fallback to full size if medium isn't generated (e.g. for small logo files)
        if ($attachment_id && !$image_url) {
            $image_url = wp_get_attachment_url($attachment_id);
        }
        $has_image     = !empty($image_url);

        echo '<div class="mfe-image-field mfe-field" data-type="image">';
        if (!empty($field['label'])) {
            echo '<label class="mfe-field-label">' . esc_html($field['label']) . '</label>';
        }

        echo '<div class="mfe-image-wrap ' . ($has_image ? 'has-value' : 'is-empty') . '">';
        echo '<input type="hidden" name="' . esc_attr($name) . '" value="' . esc_attr($attachment_id) . '" class="mfe-image-id">';

        // --- Empty UI ---
        echo '<div class="mfe-image-empty hide-if-value">';
        echo '<div class="mfe-image-placeholder mfe-upload-btn">';
        echo '<span class="dashicons dashicons-images-alt2"></span>';
        echo '<span class="mfe-image-placeholder-text">' . esc_html__('Add Image', 'metaforge-engine') . '</span>';
        echo '</div>';
        echo '</div>';

        // --- Filled UI ---
        // Always render the preview wrapper so JS can target it,
        // but hide it via inline style when no image is set.
        // The has-value / is-empty classes on the wrap already toggle
        // .show-if-value via CSS, but we also guard the wrapper itself.
        echo '<div class="mfe-image-preview show-if-value">';
        if ($has_image) {
            echo '<img src="' . esc_url($image_url) . '" alt="">';
        }
        echo '<div class="mfe-image-actions">';
        echo '<a href="#" class="mfe-icon-btn mfe-upload-btn" title="Edit"><span class="dashicons dashicons-edit"></span></a>';
        echo '<a href="#" class="mfe-icon-btn mfe-remove-btn" title="Remove"><span class="dashicons dashicons-no-alt"></span></a>';
        echo '</div>'; // close actions
        echo '</div>'; // close preview

        echo '</div>'; // close wrap
        echo '</div>'; // close field
    }

    public function format_value($value, $post_id, $field) {
        $format = $field['image_return_format'] ?? 'array';
        return metaforge_format_image($value, $format);
    }

    public function sanitize($value, $field) {
        return intval($value);
    }
}

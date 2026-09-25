<?php
if (!defined('ABSPATH'))
    exit;

class MetaForge_GalleryField extends MetaForge_Field_Type
{

    public function __construct()
    {
        $this->name = 'gallery';
        $this->label = 'Gallery';
        $this->category = 'content';
    }

    public function render($field, $value = '', $name = null)
    {
        $name = $name ?: "metaforge[{$field['name']}]";

        $ids = [];
        if (!empty($value)) {
            $ids = is_array($value) ? $value : explode(',', (string) $value);
            $ids = array_filter(array_map('intval', $ids));
        }

        $ids_string = !empty($ids) ? implode(',', $ids) : '';
        $has_images = !empty($ids);

        echo '<div class="mfe-gallery-field mfe-field" data-type="gallery">';
        if (!empty($field['label'])) {
            echo '<label class="mfe-field-label">' . esc_html($field['label']) . '</label>';
        }

        echo '<div class="mfe-gallery-wrap ' . ($has_images ? 'has-value' : 'is-empty') . '">';
        echo '<input type="hidden" name="' . esc_attr($name) . '" value="' . esc_attr($ids_string) . '" class="mfe-gallery-ids">';

        echo '<div class="mfe-gallery-thumbnails">';
        if ($has_images) {
            foreach ($ids as $attachment_id) {
                $thumb_url = wp_get_attachment_image_url($attachment_id, 'thumbnail') ?: wp_get_attachment_url($attachment_id);
                if ($thumb_url) {
                    echo '<div class="mfe-gallery-thumb" data-id="' . esc_attr($attachment_id) . '">';
                    echo '<img src="' . esc_url($thumb_url) . '">';
                    echo '<a href="#" class="mfe-gallery-remove" title="Remove">&times;</a>';
                    echo '</div>';
                }
            }
        }
        echo '</div>';

        echo '<div class="mfe-gallery-actions">';
        echo '<button type="button" class="button mfe-gallery-add-btn">'
            . '<span class="dashicons dashicons-images-alt2"></span>'
            . esc_html__('Add / Edit Gallery', 'metaforge-engine')
            . '</button>';
        if ($has_images) {
            echo '<button type="button" class="button button-link-delete mfe-gallery-clear-btn">' . esc_html__('Clear All', 'metaforge-engine') . '</button>';
        }
        echo '</div>';

        echo '</div>'; // close wrap
        echo '</div>'; // close field
    }

    public function format_value($value, $post_id, $field)
    {
        if (empty($value))
            return [];
        $ids = is_array($value) ? $value : explode(',', (string) $value);
        $ids = array_filter(array_map('intval', $ids));
        if (empty($ids))
            return [];

        $format = $field['image_return_format'] ?? 'array';
        $formatted = [];
        foreach ($ids as $id) {
            $img = metaforge_format_image($id, $format);
            if ($img) {
                $formatted[] = $img;
            }
        }
        return $formatted;
    }

    public function sanitize($value, $field)
    {
        if (is_array($value)) {
            $ids = array_filter(array_map('intval', $value));
            return implode(',', $ids);
        }
        $ids = array_filter(array_map('intval', explode(',', (string) $value)));
        return implode(',', $ids);
    }
}

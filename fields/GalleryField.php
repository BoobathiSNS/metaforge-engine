<?php
if (!defined('ABSPATH'))
    exit;

class MFE_GalleryField extends MFE_Field_Type
{

    public function __construct()
    {
        $this->name = 'gallery';
        $this->label = 'Gallery';
        $this->category = 'content';
    }

    public function render($field, $value = '', $name = null)
    {
        $name = $name ?: "mfe[{$field['name']}]";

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

        echo '<div class="mfe-gallery-thumbnails" style="display:flex; flex-wrap:wrap; gap:8px; margin-bottom:8px;">';
        if ($has_images) {
            foreach ($ids as $attachment_id) {
                $thumb_url = wp_get_attachment_image_url($attachment_id, 'thumbnail') ?: wp_get_attachment_url($attachment_id);
                if ($thumb_url) {
                    echo '<div class="mfe-gallery-thumb" data-id="' . esc_attr($attachment_id) . '" style="position:relative; width:80px; height:80px; border-radius:6px; overflow:hidden; border:1px solid #cbd5e1; background:#f8fafc;">';
                    echo '<img src="' . esc_url($thumb_url) . '" style="width:100%; height:100%; object-fit:cover;">';
                    echo '<a href="#" class="mfe-gallery-remove" title="Remove" style="position:absolute; top:2px; right:2px; background:rgba(0,0,0,0.6); color:#fff; border-radius:50%; width:18px; height:18px; display:flex; align-items:center; justify-content:center; text-decoration:none; font-size:12px;">&times;</a>';
                    echo '</div>';
                }
            }
        }
        echo '</div>';

        echo '<div class="mfe-gallery-actions" style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">';
        echo '<button type="button" class="button mfe-gallery-add-btn" style="display:inline-flex; align-items:center; gap:5px;">'
            . '<span class="dashicons dashicons-images-alt2" style="font-size:16px; width:16px; height:16px; flex-shrink:0;line-height: normal;"></span>'
            . esc_html__('Add / Edit Gallery', 'metaforge-engine')
            . '</button>';
        if ($has_images) {
            echo '<button type="button" class="button button-link-delete mfe-gallery-clear-btn" style="display:inline-flex; align-items:center;">' . esc_html__('Clear All', 'metaforge-engine') . '</button>';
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
            $img = _mfe_format_image($id, $format);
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

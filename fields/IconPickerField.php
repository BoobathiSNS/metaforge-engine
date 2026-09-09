<?php
if (!defined('ABSPATH')) exit;

class MFE_IconPickerField extends MFE_Field_Type {

    public function __construct() {
        $this->name     = 'icon_picker';
        $this->label    = 'Icon Picker';
        $this->category = 'basic';
    }

    public function render($field, $value = '', $name = null) {
        $name = $name ?: "mfe[{$field['name']}]";
        $current_icon = is_array($value) ? ($value['icon'] ?? 'dashicons-admin-generic') : ($value ?: 'dashicons-admin-generic');
        $icon_type = is_array($value) ? ($value['type'] ?? 'dashicons') : 'dashicons';

        $popular_dashicons = [
            'dashicons-admin-generic', 'dashicons-admin-home', 'dashicons-admin-post', 'dashicons-admin-users',
            'dashicons-star-filled', 'dashicons-star-empty', 'dashicons-heart', 'dashicons-cart',
            'dashicons-email', 'dashicons-phone', 'dashicons-location', 'dashicons-calendar-alt',
            'dashicons-clock', 'dashicons-camera', 'dashicons-video-alt3', 'dashicons-format-image',
            'dashicons-format-gallery', 'dashicons-format-audio', 'dashicons-portfolio', 'dashicons-awards',
            'dashicons-flag', 'dashicons-search', 'dashicons-bell', 'dashicons-shield',
            'dashicons-tag', 'dashicons-category', 'dashicons-share', 'dashicons-download',
            'dashicons-upload', 'dashicons-external', 'dashicons-facebook', 'dashicons-twitter',
            'dashicons-instagram', 'dashicons-linkedin', 'dashicons-youtube', 'dashicons-whatsapp'
        ];

        echo '<div class="mfe-field mfe-icon-picker-wrap" data-name="' . esc_attr($name) . '">';
        echo '<label>' . esc_html($field['label']) . '</label>';
        echo '<div class="mfe-input mfe-icon-picker-control" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">';
        
        // Icon Preview Box
        echo '<div class="mfe-icon-preview" style="width:42px;height:42px;background:#f8fafc;border:1px solid #cbd5e1;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:22px;color:#0f172a;">';
        echo '<span class="dashicons ' . esc_attr($current_icon) . '"></span>';
        echo '</div>';

        // Value Input
        echo '<input type="text" name="' . esc_attr($name) . '" value="' . esc_attr($current_icon) . '" class="mfe-icon-input mfe-text" placeholder="e.g. dashicons-star-filled" style="width:240px;">';
        
        // Quick Dropdown Selector
        echo '<select class="mfe-icon-quick-select" style="max-width:200px;">';
        echo '<option value="">-- Choose Common Icon --</option>';
        foreach ($popular_dashicons as $icon) {
            $label = ucwords(str_replace(['dashicons-', '-'], ['', ' '], $icon));
            echo '<option value="' . esc_attr($icon) . '"' . selected($icon, $current_icon, false) . '>' . esc_html($label) . '</option>';
        }
        echo '</select>';

        echo '</div>';
        echo '</div>';
    }

    public function format_value($value, $post_id, $field) {
        if (is_array($value)) {
            return $value;
        }
        $icon = (string) $value;
        return [
            'type'  => (strpos($icon, 'dashicons-') === 0) ? 'dashicons' : 'custom',
            'icon'  => $icon,
            'class' => $icon,
        ];
    }

    public function sanitize($value, $field) {
        if (is_array($value)) {
            return [
                'type' => sanitize_key($value['type'] ?? 'dashicons'),
                'icon' => sanitize_text_field($value['icon'] ?? ''),
            ];
        }
        return sanitize_text_field((string) $value);
    }
}

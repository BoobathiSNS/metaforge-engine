<?php
if (!defined('ABSPATH')) exit;

class MFE_TabField extends MFE_Field_Type {

    public function __construct() {
        $this->name     = 'tab';
        $this->label    = 'Tab Divider';
        $this->category = 'layout';
    }

    public function render($field, $value = '', $name = null) {
        $is_endpoint = !empty($field['endpoint']);
        $label = !empty($field['label']) ? $field['label'] : 'Tab';
        $slug  = sanitize_title($field['name'] ?? $label);

        if ($is_endpoint) {
            echo '<div class="mfe-field mfe-tab-field-divider mfe-tab-endpoint" data-type="tab" data-endpoint="1" style="display:none;"></div>';
            return;
        }

        echo '<div class="mfe-field mfe-tab-field-divider" data-type="tab" data-endpoint="0" data-tab-slug="' . esc_attr($slug) . '" style="border-bottom:2px solid #3b82f6; margin:20px 0 12px 0; padding-bottom:4px;">';
        echo '<h4 style="margin:0; font-size:14px; font-weight:700; color:#1e40af; display:flex; align-items:center;">';
        echo '<span class="dashicons dashicons-category" style="margin-right:6px; font-size:16px;"></span> ';
        echo esc_html($label);
        echo '</h4>';
        echo '</div>';
    }

    public function format_value($value, $post_id, $field) {
        return null;
    }

    public function sanitize($value, $field) {
        return null;
    }
}

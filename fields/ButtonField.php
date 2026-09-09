<?php
if (!defined('ABSPATH')) exit;

class MFE_ButtonField extends MFE_Field_Type {

    public function __construct() {
        $this->name     = 'button';
        $this->label    = 'Button / CTA';
        $this->category = 'relational';
    }

    public function render($field, $value = '', $name = null) {
        $name   = $name ?: "mfe[{$field['name']}]";
        $url    = is_array($value) ? ($value['url']    ?? '') : '';
        $text   = is_array($value) ? ($value['text']   ?? '') : '';
        $target = is_array($value) ? ($value['target'] ?? '_self') : '_self';
        $style  = is_array($value) ? ($value['style']  ?? 'primary') : 'primary';

        echo '<div class="mfe-field mfe-button-field-wrap" data-name="' . esc_attr($name) . '">';
        echo '<label>' . esc_html($field['label']) . '</label>';
        echo '<div class="mfe-input" style="display:grid;grid-template-columns:repeat(auto-fit, minmax(180px, 1fr));gap:10px;background:#f8fafc;padding:12px;border:1px solid #e2e8f0;border-radius:8px;">';

        // Button Text
        echo '<div>';
        echo '<label style="font-size:11px;color:#64748b;font-weight:600;display:block;margin-bottom:4px;">Button Text</label>';
        echo '<input type="text" name="' . esc_attr($name) . '[text]" value="' . esc_attr($text) . '" placeholder="e.g. Get Started Now" class="mfe-text" style="width:100%;">';
        echo '</div>';

        // Target URL
        echo '<div>';
        echo '<label style="font-size:11px;color:#64748b;font-weight:600;display:block;margin-bottom:4px;">Target URL</label>';
        echo '<input type="url" name="' . esc_attr($name) . '[url]" value="' . esc_attr($url) . '" placeholder="https://example.com" class="mfe-text" style="width:100%;">';
        echo '</div>';

        // Target Window
        echo '<div>';
        echo '<label style="font-size:11px;color:#64748b;font-weight:600;display:block;margin-bottom:4px;">Open In</label>';
        echo '<select name="' . esc_attr($name) . '[target]" class="mfe-select" style="width:100%;">';
        echo '<option value="_self"' . selected($target, '_self', false) . '>Same Tab (_self)</option>';
        echo '<option value="_blank"' . selected($target, '_blank', false) . '>New Window (_blank)</option>';
        echo '</select>';
        echo '</div>';

        // Button Style
        echo '<div>';
        echo '<label style="font-size:11px;color:#64748b;font-weight:600;display:block;margin-bottom:4px;">Style</label>';
        echo '<select name="' . esc_attr($name) . '[style]" class="mfe-select" style="width:100%;">';
        echo '<option value="primary"' . selected($style, 'primary', false) . '>Primary Solid</option>';
        echo '<option value="secondary"' . selected($style, 'secondary', false) . '>Secondary Solid</option>';
        echo '<option value="outline"' . selected($style, 'outline', false) . '>Outline / Border</option>';
        echo '<option value="ghost"' . selected($style, 'ghost', false) . '>Ghost / Text Link</option>';
        echo '</select>';
        echo '</div>';

        echo '</div>';
        echo '</div>';
    }

    public function format_value($value, $post_id, $field) {
        if (is_array($value)) {
            return [
                'url'    => (string) ($value['url']    ?? ''),
                'title'  => (string) ($value['text']   ?? ''),
                'text'   => (string) ($value['text']   ?? ''),
                'target' => (string) ($value['target'] ?? '_self'),
                'style'  => (string) ($value['style']  ?? 'primary'),
            ];
        }
        return [
            'url'    => (string) $value,
            'title'  => '',
            'text'   => '',
            'target' => '_self',
            'style'  => 'primary',
        ];
    }

    public function sanitize($value, $field) {
        if (is_array($value)) {
            return [
                'url'    => esc_url_raw($value['url'] ?? ''),
                'text'   => sanitize_text_field($value['text'] ?? ''),
                'target' => in_array($value['target'] ?? '', ['_blank', '_self'], true) ? $value['target'] : '_self',
                'style'  => sanitize_key($value['style'] ?? 'primary'),
            ];
        }
        return [
            'url'    => esc_url_raw((string) $value),
            'text'   => '',
            'target' => '_self',
            'style'  => 'primary',
        ];
    }
}

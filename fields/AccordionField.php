<?php
if (!defined('ABSPATH')) exit;

class MFE_AccordionField extends MFE_Field_Type {

    public function __construct() {
        $this->name     = 'accordion';
        $this->label    = 'Accordion Divider';
        $this->category = 'layout';
    }

    public function render($field, $value = '', $name = null) {
        $label = !empty($field['label']) ? $field['label'] : 'Accordion Section';

        echo '<div class="mfe-field mfe-accordion-field-divider" data-type="accordion" style="background:#f8fafc; border:1px solid #cbd5e1; border-radius:6px; padding:10px 14px; margin:16px 0 8px 0; cursor:pointer;">';
        echo '<h4 style="margin:0; font-size:13px; font-weight:600; color:#334155; display:flex; justify-content:space-between; align-items:center;">';
        echo '<span style="display:inline-flex; align-items:center; gap:6px;"><span class="dashicons dashicons-arrow-down-alt2" style="font-size:16px; width:16px; height:16px; color:#64748b; flex-shrink:0;"></span>' . esc_html($label) . '</span>';
        echo '<span class="mfe-accordion-badge" style="font-size:11px; background:#e2e8f0; color:#475569; padding:2px 8px; border-radius:10px; flex-shrink:0;">Section</span>';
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

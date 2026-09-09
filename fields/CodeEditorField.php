<?php
if (!defined('ABSPATH')) exit;

class MFE_CodeEditorField extends MFE_Field_Type {

    public function __construct() {
        $this->name     = 'code_editor';
        $this->label    = 'Code Editor';
        $this->category = 'advanced';
    }

    public function render($field, $value = '', $name = null) {
        $name = $name ?: "mfe[{$field['name']}]";
        $lang = $field['code_language'] ?? 'html';
        $rows = intval($field['rows'] ?? 8);
        if ($rows < 3) $rows = 8;

        echo '<div class="mfe-field mfe-code-editor-wrap" data-name="' . esc_attr($name) . '" data-language="' . esc_attr($lang) . '">';
        echo '<label>' . esc_html($field['label']) . ' <span style="font-size:11px;color:#64748b;font-weight:normal;">(' . esc_html(strtoupper($lang)) . ')</span></label>';
        echo '<div class="mfe-input">';
        echo '<textarea name="' . esc_attr($name) . '" rows="' . esc_attr($rows) . '" class="mfe-code-editor-textarea" style="width:100%;font-family:\'Courier New\',Courier,monospace;font-size:13px;line-height:1.5;background:#1e293b;color:#f8fafc;padding:12px;border-radius:8px;border:1px solid #334155;tab-size:4;" placeholder="// Enter code here...">' . esc_textarea((string)$value) . '</textarea>';
        echo '</div>';
        echo '</div>';
    }

    public function format_value($value, $post_id, $field) {
        return (string) $value;
    }

    public function sanitize($value, $field) {
        // Allow full code characters while preventing unslashed DB escapes
        return wp_unslash((string) $value);
    }
}

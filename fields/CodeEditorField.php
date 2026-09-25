<?php
if (!defined('ABSPATH')) exit;

class MetaForge_CodeEditorField extends MetaForge_Field_Type {

    public function __construct() {
        $this->name     = 'code_editor';
        $this->label    = 'Code Editor';
        $this->category = 'advanced';
    }

    public function render($field, $value = '', $name = null) {
        $name = $name ?: "metaforge[{$field['name']}]";
        $lang = $field['code_language'] ?? 'html';
        $rows = intval($field['rows'] ?? 8);
        if ($rows < 3) $rows = 8;

        echo '<div class="mfe-field mfe-code-editor-wrap" data-name="' . esc_attr($name) . '" data-language="' . esc_attr($lang) . '">';
        echo '<label>' . esc_html($field['label']) . ' <span class="mfe-code-lang-badge">(' . esc_html(strtoupper($lang)) . ')</span></label>';
        echo '<div class="mfe-input">';
        echo '<textarea name="' . esc_attr($name) . '" rows="' . esc_attr($rows) . '" class="mfe-code-editor-textarea" placeholder="// Enter code here...">' . esc_textarea((string)$value) . '</textarea>';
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

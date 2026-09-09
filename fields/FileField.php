<?php

if (!defined('ABSPATH')) exit;

class MFE_FileField extends MFE_Field_Type {

    public function __construct() {
        $this->name     = 'file';
        $this->label    = 'File';
        $this->category = 'content';
    }

    public function render($field, $value = '', $name = null) {
        $name = $name ?: "mfe[{$field['name']}]";
        $file_url = '';
        $filename = '';

        if (!empty($value)) {
            $file_url = wp_get_attachment_url($value);
            $filename = basename(get_attached_file($value));
        }

        echo '<div class="mfe-field">';
            echo '<label>' . esc_html($field['label']) . '</label>';
            echo '<div class="mfe-input mfe-file-wrap" style="display:flex; align-items:center; gap:10px;">';
                
                echo '<input type="hidden" name="'.esc_attr($name).'" class="mfe-file-id" value="'.esc_attr($value).'">';
                
                echo '<div class="mfe-file-preview" style="' . ($file_url ? '' : 'display:none;') . '">';
                    echo '<a href="'.esc_url($file_url).'" target="_blank" class="mfe-filename">'.esc_html($filename).'</a>';
                echo '</div>';

                echo '<button type="button" class="button mfe-select-media" data-title="Select File" data-button="Use File" data-type="" style="' . ($file_url ? 'display:none;' : '') . '">Select File</button>';
                
                echo '<button type="button" class="button mfe-remove-media" style="' . ($file_url ? '' : 'display:none;') . '">Remove</button>';

            echo '</div>';
        echo '</div>';
    }

    public function format_value($value, $post_id, $field) {
        return _mfe_format_file($value);
    }

    public function sanitize($value, $field) {
        return intval($value);
    }
}

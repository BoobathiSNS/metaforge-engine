<?php

if (!defined('ABSPATH')) exit;

class MetaForge_FileField extends MetaForge_Field_Type {

    public function __construct() {
        $this->name     = 'file';
        $this->label    = 'File';
        $this->category = 'content';
    }

    public function render($field, $value = '', $name = null) {
        $name = $name ?: "metaforge[{$field['name']}]";
        $file_url = '';
        $filename = '';

        if (!empty($value)) {
            $file_url = wp_get_attachment_url($value);
            $filename = basename(get_attached_file($value));
        }

        echo '<div class="mfe-field">';
            echo '<label>' . esc_html($field['label']) . '</label>';
            echo '<div class="mfe-input mfe-file-wrap">';
                
                echo '<input type="hidden" name="'.esc_attr($name).'" class="mfe-file-id" value="'.esc_attr($value).'">';
                
                $preview_hidden = $file_url ? '' : ' mfe-hidden';
                echo '<div class="mfe-file-preview' . esc_attr($preview_hidden) . '">';
                    echo '<a href="'.esc_url($file_url).'" target="_blank" class="mfe-filename">'.esc_html($filename).'</a>';
                echo '</div>';

                $select_hidden = $file_url ? ' mfe-hidden' : '';
                echo '<button type="button" class="button mfe-select-media' . esc_attr($select_hidden) . '" data-title="Select File" data-button="Use File" data-type="">Select File</button>';
                
                $remove_hidden = $file_url ? '' : ' mfe-hidden';
                echo '<button type="button" class="button mfe-remove-media' . esc_attr($remove_hidden) . '">Remove</button>';

            echo '</div>';
        echo '</div>';
    }

    public function format_value($value, $post_id, $field) {
        return metaforge_format_file($value);
    }

    public function sanitize($value, $field) {
        return intval($value);
    }
}

<?php
if (!defined('ABSPATH')) exit;

class MetaForge_AccordionField extends MetaForge_Field_Type {

    public function __construct() {
        $this->name     = 'accordion';
        $this->label    = 'Accordion Divider';
        $this->category = 'layout';
    }

    public function render($field, $value = '', $name = null) {
        $label = !empty($field['label']) ? $field['label'] : 'Accordion Section';

        echo '<div class="mfe-field mfe-accordion-field-divider" data-type="accordion">';
        echo '<h4 class="mfe-accordion-header">';
        echo '<span class="mfe-accordion-title-wrap"><span class="dashicons dashicons-arrow-down-alt2"></span>' . esc_html($label) . '</span>';
        echo '<span class="mfe-accordion-badge">Section</span>';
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

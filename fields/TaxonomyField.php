<?php

if (!defined('ABSPATH')) exit;

class MFE_TaxonomyField extends MFE_Field_Type {

    public function __construct() {
        $this->name     = 'taxonomy';
        $this->label    = 'Taxonomy';
        $this->category = 'relational';
    }

    public function render($field, $value = '', $name = null) {
        $name           = $name ?: "mfe[{$field['name']}]";
        $dynamic_source = sanitize_key($field['dynamic_source'] ?? '');
        $appearance     = $field['appearance'] ?? 'select';

        // Backward compatibility for the old 'multiple' toggle
        if (isset($field['multiple']) && empty($field['appearance'])) {
            $appearance = !empty($field['multiple']) ? 'multi_select' : 'select';
        }

        $is_multiple    = in_array($appearance, ['checkbox', 'multi_select']);
        $name_attr      = $is_multiple ? $name . '[]' : $name;
        $val_array      = is_array($value) ? $value : (array) $value;

        // --- Dynamic mode: linked to a post_type_selector field ---------------
        if (!empty($dynamic_source)) {
            echo '<div class="mfe-field mfe-taxonomy-dynamic"'
                . ' data-dynamic-source="' . esc_attr($dynamic_source) . '"'
                . ' data-field-name="' . esc_attr($field['name']) . '"'
                . ' data-appearance="' . esc_attr($appearance) . '"'
                . ' data-name-attr="' . esc_attr($name_attr) . '">';
                echo '<label>' . esc_html($field['label']) . '</label>';
                echo '<div class="mfe-input">';

                                    // Render a container or select based on appearance
                    if ($appearance === 'checkbox' || $appearance === 'radio') {
                        $list_class = $appearance === 'checkbox' ? 'mfe-choice-list mfe-checkbox-list mfe-tax-target' : 'mfe-choice-list mfe-radio-list mfe-tax-target';
                        // Container for AJAX to inject checkboxes/radios
                        echo '<div class="' . esc_attr($list_class) . '" data-selected-term="' . esc_attr(wp_json_encode($val_array)) . '">';
                        if (!empty($val_array)) {
                            // Render pre-selected terms so they aren't lost before AJAX completes
                            foreach ($val_array as $term_id) {
                                $term = get_term(intval($term_id));
                                if ($term && !is_wp_error($term)) {
                                    $type = $appearance === 'checkbox' ? 'checkbox' : 'radio';
                                    echo '<label><input type="' . esc_attr($type) . '" name="' . esc_attr($name_attr) . '" value="' . esc_attr($term->term_id) . '" checked><span> ' . esc_html($term->name) . '</span></label>';
                                }
                            }
                        }
                        echo '</div>';
                    } else {
                        // Render select (single or multiple)
                        $placeholder = '— Select ' . esc_html($field['label']) . ' —';
                        if ($appearance === 'multi_select') {
                            echo '<select class="mfe-tax-target mfe-select2" name="' . esc_attr($name_attr) . '" multiple="multiple" data-placeholder="' . esc_attr($placeholder) . '" data-selected-term="' . esc_attr(wp_json_encode($val_array)) . '">';
                        } else {
                            echo '<select class="mfe-tax-target mfe-select2" name="' . esc_attr($name_attr) . '" data-placeholder="' . esc_attr($placeholder) . '" data-selected-term="' . esc_attr(wp_json_encode($val_array)) . '">';
                            echo '<option value="">' . esc_html($placeholder) . '</option>';
                        }
                        if (!empty($val_array)) {
                            foreach ($val_array as $term_id) {
                                $term = get_term(intval($term_id));
                                if ($term && !is_wp_error($term)) {
                                    echo '<option value="' . esc_attr($term->term_id) . '" selected>' . esc_html($term->name) . '</option>';
                                }
                            }
                        }
                        echo '</select>';
                    }

                    echo '<span class="mfe-tax-loading" style="display:none;margin-left:8px;font-size:12px;color:#888;">Loading&hellip;</span>';
                echo '</div>';
            echo '</div>';
            return;
        }

        // --- Static mode: taxonomy slug set manually in field options ---------
        $taxonomy = 'category';
        if (!empty($field['taxonomy_slug'])) {
            $taxonomy = sanitize_key($field['taxonomy_slug']);
        } elseif (!empty($field['options_raw'])) {
            $lines = explode("\n", trim($field['options_raw']));
            if (!empty($lines[0])) {
                $taxonomy = sanitize_key(trim($lines[0]));
            }
        }

        $terms = get_terms([
            'taxonomy'   => $taxonomy,
            'hide_empty' => false,
        ]);

        echo '<div class="mfe-field">';
            echo '<label>' . esc_html($field['label']) . '</label>';
            echo '<div class="mfe-input">';

                if (!is_wp_error($terms) && !empty($terms)) {
                    if ($appearance === 'checkbox' || $appearance === 'radio') {
                        $list_class = $appearance === 'checkbox' ? 'mfe-choice-list mfe-checkbox-list' : 'mfe-choice-list mfe-radio-list';
                        echo '<div class="' . esc_attr($list_class) . '">';
                        $type = $appearance === 'checkbox' ? 'checkbox' : 'radio';
                        foreach ($terms as $term) {
                            $is_selected = in_array($term->term_id, $val_array);
                            echo '<label>';
                            echo '<input type="' . esc_attr($type) . '" name="' . esc_attr($name_attr) . '" value="' . esc_attr($term->term_id) . '" ' . checked($is_selected, true, false) . '>';
                            echo '<span>' . esc_html($term->name) . '</span>';
                            echo '</label>';
                        }
                        echo '</div>';
                    } else {
                        $placeholder = '— Select ' . esc_html($field['label']) . ' —';
                        if ($appearance === 'multi_select') {
                            echo '<select name="' . esc_attr($name_attr) . '" multiple="multiple" class="mfe-select2" data-placeholder="' . esc_attr($placeholder) . '">';
                        } else {
                            echo '<select name="' . esc_attr($name_attr) . '" class="mfe-select2" data-placeholder="' . esc_attr($placeholder) . '">';
                            echo '<option value="">' . esc_html($placeholder) . '</option>';
                        }
                        foreach ($terms as $term) {
                            $is_selected = in_array($term->term_id, $val_array);
                            echo '<option value="' . esc_attr($term->term_id) . '" ' . selected($is_selected, true, false) . '>' . esc_html($term->name) . '</option>';
                        }
                        echo '</select>';
                    }
                } else {
                    echo '<em>No terms found for taxonomy: ' . esc_html($taxonomy) . '</em>';
                }

            echo '</div>';
        echo '</div>';
    }

    public function sanitize($value, $field) {
        if (is_array($value)) {
            return array_map('intval', $value);
        }
        return intval($value);
    }
}

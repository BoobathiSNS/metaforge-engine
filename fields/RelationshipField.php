<?php

if (!defined('ABSPATH')) exit;

class MetaForge_RelationshipField extends MetaForge_Field_Type {

    public function __construct() {
        $this->name     = 'relationship';
        $this->label    = 'Relationship Field';
        $this->category = 'relational';
    }

    public function render($field, $value = '', $name = null) {
        $name = $name ?: "metaforge[{$field['name']}]";
        
        $selected_ids = [];
        if (!empty($value)) {
            $selected_ids = is_array($value) ? $value : explode(',', $value);
            $selected_ids = array_filter(array_map('intval', $selected_ids));
        }

        $selected_posts = [];
        if (!empty($selected_ids)) {
            foreach ($selected_ids as $sid) {
                $p = get_post($sid);
                if ($p) {
                    $selected_posts[] = [
                        'id' => $p->ID,
                        'title' => get_the_title($p),
                        'post_type' => get_post_type_object($p->post_type)->labels->singular_name,
                    ];
                }
            }
        }

        $default_posts = [];
        $pts = get_post_types(['public' => true], 'names');
        unset($pts['attachment'], $pts['metaforge_group'], $pts['metaforge_options']);
        
        $posts_query = get_posts([
            'post_type'      => array_values($pts),
            'posts_per_page' => 20,
            'post_status'    => 'publish',
        ]);

        foreach ($posts_query as $p) {
            $default_posts[] = [
                'id' => $p->ID,
                'title' => get_the_title($p),
                'post_type' => get_post_type_object($p->post_type)->labels->singular_name,
            ];
        }

        $nonce = wp_create_nonce('metaforge_relationship_search_nonce');

        echo '<div class="mfe-field mfe-relationship-field-wrap" data-nonce="' . esc_attr($nonce) . '" data-post-types="' . esc_attr(wp_json_encode(array_values($pts))) . '">';
            echo '<label>' . esc_html($field['label']) . '</label>';
            echo '<div class="mfe-input">';
                echo '<input type="hidden" name="' . esc_attr($name) . '" value="' . esc_attr(is_array($value) ? implode(',', $value) : $value) . '" class="mfe-relationship-value">';
                
                echo '<div class="mfe-relationship-container">';
                    
                    // Left Column: Available
                    echo '<div class="mfe-relationship-col mfe-relationship-col-available">';
                        echo '<div class="mfe-relationship-col-title">Available Posts</div>';
                        echo '<input type="text" class="mfe-relationship-search" placeholder="Search posts...">';
                        echo '<ul class="mfe-relationship-list mfe-relationship-available-list">';
                            foreach ($default_posts as $dp) {
                                $selected_class = in_array($dp['id'], $selected_ids) ? ' is-selected' : '';
                                echo '<li class="mfe-relationship-item' . esc_attr($selected_class) . '" data-id="' . absint($dp['id']) . '" data-title="' . esc_attr($dp['title']) . '" data-type="' . esc_attr($dp['post_type']) . '">';
                                    echo '<span class="mfe-relationship-item-title">' . esc_html($dp['title']) . '</span>';
                                    echo '<span class="mfe-relationship-item-type">' . esc_html($dp['post_type']) . '</span>';
                                echo '</li>';
                            }
                        echo '</ul>';
                    echo '</div>';

                    // Right Column: Selected
                    echo '<div class="mfe-relationship-col mfe-relationship-col-selected">';
                        echo '<div class="mfe-relationship-col-title">Selected Posts (Drag to reorder)</div>';
                        echo '<ul class="mfe-relationship-list mfe-relationship-selected-list mfe-sortable-list">';
                            foreach ($selected_posts as $sp) {
                                echo '<li class="mfe-relationship-item-selected" data-id="' . absint($sp['id']) . '">';
                                    echo '<div class="mfe-relationship-selected-left">';
                                        echo '<span class="dashicons dashicons-menu"></span>';
                                        echo '<span class="mfe-relationship-item-title">' . esc_html($sp['title']) . '</span>';
                                    echo '</div>';
                                    echo '<div class="mfe-relationship-selected-right">';
                                        echo '<span class="mfe-relationship-item-type">' . esc_html($sp['post_type']) . '</span>';
                                        echo '<span class="dashicons dashicons-dismiss mfe-relationship-remove" title="Remove"></span>';
                                    echo '</div>';
                                echo '</li>';
                            }
                        echo '</ul>';
                    echo '</div>';

                echo '</div>';

            echo '</div>';
        echo '</div>';
    }

    public function format_value($value, $post_id, $field) {
        if (empty($value)) return [];
        $ids = is_array($value) ? $value : explode(',', $value);
        $ids = array_filter(array_map('intval', $ids));
        if (empty($ids)) return [];
        $posts = [];
        foreach ($ids as $id) {
            $p = get_post($id);
            if ($p) {
                $posts[] = $p;
            }
        }
        return $posts;
    }

    public function sanitize($value, $field) {
        if (is_array($value)) {
            $ids = array_filter(array_map('intval', $value));
            return implode(',', $ids);
        }
        $ids = array_filter(array_map('intval', explode(',', $value)));
        return implode(',', $ids);
    }
}

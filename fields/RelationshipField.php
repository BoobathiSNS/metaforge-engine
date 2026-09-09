<?php

if (!defined('ABSPATH')) exit;

class MFE_RelationshipField extends MFE_Field_Type {

    public function __construct() {
        $this->name     = 'relationship';
        $this->label    = 'Relationship Field';
        $this->category = 'relational';
    }

    public function render($field, $value = '', $name = null) {
        $name = $name ?: "mfe[{$field['name']}]";
        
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
        unset($pts['attachment'], $pts['mfe_field_group'], $pts['mfe_options_store']);
        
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

        $nonce = wp_create_nonce('mfe_relationship_search_nonce');

        echo '<div class="mfe-field mfe-relationship-field-wrap" data-nonce="' . esc_attr($nonce) . '" data-post-types="' . esc_attr(wp_json_encode(array_values($pts))) . '">';
            echo '<label>' . esc_html($field['label']) . '</label>';
            echo '<div class="mfe-input">';
                echo '<input type="hidden" name="' . esc_attr($name) . '" value="' . esc_attr(is_array($value) ? implode(',', $value) : $value) . '" class="mfe-relationship-value">';
                
                echo '<div class="mfe-relationship-container" style="display:flex; gap:16px; border:1px solid #d1d5db; border-radius:8px; background:#fff; padding:12px; max-width:680px; box-sizing:border-box;">';
                    
                    // Left Column: Available
                    echo '<div class="mfe-relationship-col mfe-relationship-col-available" style="flex:1; display:flex; flex-direction:column; gap:8px; width:50%;">';
                        echo '<div style="font-weight:600; font-size:12px; color:#4b5563;">Available Posts</div>';
                        echo '<input type="text" class="mfe-relationship-search" placeholder="Search posts..." style="width:100%; height:30px; border-radius:4px; border:1px solid #d1d5db; padding:0 8px; font-size:12px; box-sizing:border-box;">';
                        echo '<ul class="mfe-relationship-list mfe-relationship-available-list" style="margin:0; padding:0; list-style:none; height:200px; overflow-y:auto; border:1px solid #e5e7eb; border-radius:4px; background:#f9fafb;">';
                            foreach ($default_posts as $dp) {
                                $selected_class = in_array($dp['id'], $selected_ids) ? ' is-selected' : '';
                                echo '<li class="mfe-relationship-item' . esc_attr($selected_class) . '" data-id="' . absint($dp['id']) . '" data-title="' . esc_attr($dp['title']) . '" data-type="' . esc_attr($dp['post_type']) . '" style="padding:6px 10px; border-bottom:1px solid #f3f4f6; cursor:pointer; font-size:12px; display:flex; justify-content:space-between; align-items:center; user-select:none;">';
                                    echo '<span style="flex:1; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">' . esc_html($dp['title']) . '</span>';
                                    echo '<span style="font-size:10px; color:#6b7280; background:#e5e7eb; padding:2px 6px; border-radius:10px; margin-left:8px; white-space:nowrap;">' . esc_html($dp['post_type']) . '</span>';
                                echo '</li>';
                            }
                        echo '</ul>';
                    echo '</div>';

                    // Right Column: Selected
                    echo '<div class="mfe-relationship-col mfe-relationship-col-selected" style="flex:1; display:flex; flex-direction:column; gap:8px; width:50%;">';
                        echo '<div style="font-weight:600; font-size:12px; color:#4b5563;">Selected Posts (Drag to reorder)</div>';
                        echo '<ul class="mfe-relationship-list mfe-relationship-selected-list mfe-sortable-list" style="margin:0; padding:0; list-style:none; height:238px; overflow-y:auto; border:1px solid #e5e7eb; border-radius:4px; background:#fff;">';
                            foreach ($selected_posts as $sp) {
                                echo '<li class="mfe-relationship-item-selected" data-id="' . absint($sp['id']) . '" style="padding:6px 10px; border-bottom:1px solid #f3f4f6; cursor:grab; font-size:12px; display:flex; justify-content:space-between; align-items:center; background:#f9fafb;">';
                                    echo '<div style="display:flex; align-items:center; flex:1; overflow:hidden;">';
                                        echo '<span class="dashicons dashicons-menu" style="font-size:14px; width:14px; height:14px; color:#9ca3af; margin-right:8px; cursor:grab;"></span>';
                                        echo '<span style="flex:1; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">' . esc_html($sp['title']) . '</span>';
                                    echo '</div>';
                                    echo '<div style="display:flex; align-items:center;">';
                                        echo '<span style="font-size:10px; color:#6b7280; background:#e5e7eb; padding:2px 6px; border-radius:10px; margin-left:8px; margin-right:8px; white-space:nowrap;">' . esc_html($sp['post_type']) . '</span>';
                                        echo '<span class="dashicons dashicons-dismiss mfe-relationship-remove" style="font-size:14px; width:14px; height:14px; color:#ef4444; cursor:pointer;" title="Remove"></span>';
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

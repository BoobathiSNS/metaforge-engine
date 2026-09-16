<?php

if (!defined('ABSPATH')) exit;

class MFE_FallbackContent {
    private $enabled;

    public function __construct() {
        $settings = get_option('mfe_ai_settings', []);
        $this->enabled = !empty($settings['fallback_ai']);
        
        if ($this->enabled) {
            add_action('save_post', [$this, 'schedule_fallback_generation'], 99, 3);
            add_action('mfe_async_fallback_generation', [$this, 'process_fallback_generation']);
        }
    }

    public function schedule_fallback_generation($post_id, $post, $update) {
        if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
            return;
        }

        // Schedule async event to avoid blocking UI during post save
        if (!wp_next_scheduled('mfe_async_fallback_generation', [$post_id])) {
            wp_schedule_single_event(time(), 'mfe_async_fallback_generation', [$post_id]);
        }
    }

    public function process_fallback_generation($post_id) {
        $post = get_post($post_id);
        if (!$post) return;

        $client = new MFE_APIClient();
        if (!$client->is_ready()) return;

        $fm = new MFE_FieldManager();
        $groups = $fm->get_groups_by_post_type($post->post_type, $post_id);
        if (empty($groups)) return;

        $fields_to_fill = [];
        $existing_data = [];
        $supported_types = ['text', 'textarea', 'wysiwyg', 'image', 'color_picker', 'true_false', 'select', 'checkbox', 'number'];

        foreach ($groups as $group) {
            foreach ($group['fields'] as $field) {
                if (in_array($field['type'], $supported_types)) {
                    $val = get_post_meta($post_id, $field['name'], true);
                    if (empty($val)) {
                        $fields_to_fill[] = $field;
                    } else {
                        $existing_data[$field['name']] = $val;
                    }
                }
            }
        }

        if (empty($fields_to_fill)) return;

        $system_prompt = "You are an AI content generator for WordPress metadata.
Generate appropriate fallback content for the explicitly requested empty fields, based on the Post Title, Post Content, and other known meta values.

Return a JSON object containing key-value pairs matching the field names.
Requirements by field type:
1. text / textarea / wysiwyg: Return a string representing relevant content.
2. image: Return a keyword or description of a relevant image (e.g. \"modern office building\", \"fresh salad\", etc.).
3. color_picker: Return a 6-digit hex color code matching the post topic (e.g. \"#4f46e5\").
4. true_false: Return 1 or 0 (as an integer).
5. select: Return one of the keys from the provided 'available_choices' (keys are the part before the colon in each choice line, or the value itself if no colon).
6. checkbox: Return an array of keys from the provided 'available_choices'.
7. number: Return a realistic numeric value (integer or float).

Example output:
{
  \"field_name_text\": \"Generated content\",
  \"field_name_image\": \"mountain landscape\",
  \"field_name_color\": \"#3b82f6\",
  \"field_name_bool\": 1,
  \"field_name_select\": \"key1\",
  \"field_name_checkbox\": [\"key1\", \"key2\"],
  \"field_name_number\": 42
}";

        $context = [
            'post_title' => $post->post_title,
            'post_content' => wp_strip_all_tags($post->post_content),
            'existing_meta' => $existing_data,
            'empty_fields_to_fill' => array_map(function($f) { 
                $data = [
                    'name' => $f['name'],
                    'label' => $f['label'],
                    'type' => $f['type']
                ];
                if (in_array($f['type'], ['select', 'checkbox']) && !empty($f['options_raw'])) {
                    $data['available_choices'] = $f['options_raw'];
                }
                return $data;
            }, $fields_to_fill)
        ];

        $user_prompt = "Context Data:\n" . wp_json_encode($context);

        $response = $client->generate($system_prompt, $user_prompt, true);
        if (is_wp_error($response) || empty($response)) return;

        $response = trim($response);
        if (strpos($response, '```json') === 0) {
            $response = substr($response, 7);
            $response = substr($response, 0, -3);
            $response = trim($response);
        } elseif (strpos($response, '```') === 0) {
            $response = substr($response, 3);
            $response = substr($response, 0, -3);
            $response = trim($response);
        }

        $decoded = json_decode($response, true);
        if ($decoded && is_array($decoded)) {
            $decoded = map_deep($decoded, 'sanitize_textarea_field');
            foreach ($decoded as $key => $val) {
                // Find matching field definition
                $field_def = null;
                foreach ($fields_to_fill as $f) {
                    if ($f['name'] === $key) {
                        $field_def = $f;
                        break;
                    }
                }

                if (!$field_def) continue;

                $current = get_post_meta($post_id, $key, true);
                if (empty($current)) {
                    $save_val = null;

                    switch ($field_def['type']) {
                        case 'wysiwyg':
                            $save_val = wp_kses_post($val);
                            break;
                        case 'true_false':
                            $save_val = !empty($val) ? 1 : 0;
                            break;
                        case 'number':
                            $save_val = is_numeric($val) ? (float)$val : intval($val);
                            break;
                        case 'checkbox':
                            if (is_array($val)) {
                                $save_val = array_map('sanitize_text_field', $val);
                            } elseif (is_string($val)) {
                                $save_val = [sanitize_text_field($val)];
                            } else {
                                $save_val = [];
                            }
                            break;
                        case 'select':
                        case 'text':
                        case 'textarea':
                        case 'color_picker':
                            $save_val = sanitize_text_field($val);
                            break;
                        case 'image':
                            $keyword = sanitize_text_field($val);
                            $save_val = $this->download_placeholder_image($keyword, $post_id);
                            break;
                    }

                    if ($save_val !== null) {
                        update_post_meta($post_id, sanitize_key($key), $save_val);
                    }
                }
            }
        }
    }

    private function download_placeholder_image($keyword, $post_id) {
        global $wpdb;
        $clean_keyword = sanitize_text_field($keyword);

        // Query the media library first to see if an image with similar title/description exists to reuse
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Media library attachment query by title/content keyword.
        $attachment = $wpdb->get_col($wpdb->prepare(
            "SELECT ID FROM $wpdb->posts WHERE post_type = 'attachment' AND (post_title LIKE %s OR post_content LIKE %s) LIMIT 1",
            '%' . $wpdb->esc_like($clean_keyword) . '%',
            '%' . $wpdb->esc_like($clean_keyword) . '%'
        ));

        if (!empty($attachment)) {
            return intval($attachment[0]);
        }

        // If not found in DB, sideload from LoremFlickr
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');

        $url = 'https://loremflickr.com/1200/800/' . urlencode($keyword);
        $desc = "AI Placeholder: " . $keyword;
        
        // media_sideload_image returns HTML img tag by default, but passing 'id' returns the attachment ID
        $id = media_sideload_image($url, $post_id, $desc, 'id');
        
        if (!is_wp_error($id) && !empty($id)) {
            return intval($id);
        }

        // Final fallback: return the latest attachment ID in the media library (if any)
        $latest = get_posts([
            'post_type' => 'attachment',
            'posts_per_page' => 1,
            'post_status' => 'any'
        ]);
        if (!empty($latest)) {
            return intval($latest[0]->ID);
        }

        return null;
    }
}

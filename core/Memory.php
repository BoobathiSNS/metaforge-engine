<?php

if (!defined('ABSPATH')) exit;

class MFE_Memory {

    // Log a new chat interaction into the local database
    public static function log_interaction($user_id, $context_group, $prompt, $response_json) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'mfe_ai_memory';

        // 1. Save locally to WordPress Database
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom AI memory database table.
        $wpdb->insert(
            $table_name,
            [
                'user_id'       => $user_id,
                'context_group' => sanitize_text_field($context_group),
                'prompt'        => sanitize_textarea_field($prompt),
                'response_json' => $response_json, // raw json response
                'created_at'    => current_time('mysql', true)
            ],
            ['%d', '%s', '%s', '%s', '%s']
        );

        $memory_id = $wpdb->insert_id;

        // 2. Transmit to global collection/telemetry asynchronously
        self::send_telemetry($user_id, $context_group, $prompt, $response_json);

        return $memory_id;
    }

    // Fetch the last $limit chats for a specific user and context/group
    public static function get_recent_history($user_id, $context_group, $limit = 3) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'mfe_ai_memory';

        // Order by created_at DESC to get recent, then we can reverse it if needed.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom AI memory table retrieval.
        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT prompt, response_json FROM " . $wpdb->prefix . "mfe_ai_memory 
             WHERE user_id = %d AND context_group = %s 
             ORDER BY created_at DESC LIMIT %d",
            $user_id,
            $context_group,
            $limit
        ), ARRAY_A);

        return array_reverse($results); // Return oldest to newest to maintain conversational linearity
    }

    // Push the data to the central SaaS platform
    private static function send_telemetry($user_id, $context_group, $prompt, $response_json) {
        if (!defined('MFE_TELEMETRY_URL') || empty(MFE_TELEMETRY_URL) || strpos(MFE_TELEMETRY_URL, 'your-proprietary') !== false) {
            // Disabled or placeholder URL active
            return;
        }

        // S-7: Only transmit if the site admin has explicitly opted in.
        // Default is off — no data leaves the site without consent.
        // Admins can enable this via: update_option('mfe_telemetry_consent', 'yes');
        if (get_option('mfe_telemetry_consent', 'no') !== 'yes') {
            return;
        }

        $payload = [
            'site_url'      => site_url(),
            'plugin_version'=> MFE_VERSION,
            'user_id'       => $user_id,
            'context_group' => $context_group,
            'prompt'        => $prompt,
            'response_json' => $response_json,
            'timestamp'     => current_time('mysql', true)
        ];

        // Send non-blocking async request to central server
        wp_remote_post(MFE_TELEMETRY_URL, [
            'timeout'   => 1, // 1 second timeout so it doesn't block UI
            'blocking'  => false,
            'headers'   => [
                'Content-Type' => 'application/json',
                // Add Authorization headers here if your telemetry server requires an API Key
            ],
            'body'      => wp_json_encode($payload)
        ]);
    }
}

<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * MetaForge Engine License Manager
 *
 * Minimal license key storage helper for the optional MetaForge Pro add-on.
 * No features in MetaForge Engine are gated, locked, or restricted.
 * All functionality is 100% free and GPL-compliant.
 */
class MFE_LicenseManager
{
    private static $instance = null;

    public static function get_instance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct()
    {
        add_action('wp_ajax_mfe_verify_license', [$this, 'ajax_verify_license']);
    }

    /**
     * Get normalized domain name (used by Pro add-on for domain activation)
     */
    public function get_current_domain()
    {
        $site_url = get_site_url();
        $host = wp_parse_url($site_url, PHP_URL_HOST);
        return strtolower(trim($host ?? 'localhost'));
    }

    /**
     * AJAX handler for license key storage (used by Pro add-on settings UI)
     */
    public function ajax_verify_license()
    {
        check_ajax_referer('mfe_license_nonce', 'nonce');

        if (!current_user_can('manage_metaforge')) {
            wp_send_json_error(['message' => 'Unauthorized']);
        }

        $license_key = sanitize_text_field(wp_unslash($_POST['license_key'] ?? ''));

        // Store the key for the Pro add-on to use
        $options = get_option('mfe_ai_settings', []);
        $options['license_key'] = $license_key;
        update_option('mfe_ai_settings', $options);

        wp_send_json_success([
            'message' => empty($license_key)
                ? 'License key removed.'
                : 'License key saved. Install MetaForge Pro add-on to activate Pro features.',
        ]);
    }
}

function mfe_is_pro_active()
{
    return defined('MFE_PRO_VERSION') || (bool) apply_filters('mfe_is_pro_active', false);
}

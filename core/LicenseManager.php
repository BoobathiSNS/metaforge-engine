<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * MetaForge Engine License & Domain Activation Manager
 *
 * Handles license verification, tier determination (1 Site vs Multi-Site vs Unlimited),
 * domain binding, and feature restriction enforcement across WordPress instances.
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
        add_action('admin_notices', [$this, 'render_license_notices']);
        add_action('wp_ajax_mfe_verify_license', [$this, 'ajax_verify_license']);
    }

    /**
     * Get normalized domain name for activation checks
     */
    public function get_current_domain()
    {
        $site_url = get_site_url();
        $host = wp_parse_url($site_url, PHP_URL_HOST);
        return strtolower(trim($host ?? 'localhost'));
    }

    /**
     * Analyze license key format and determine site limits
     * 
     * Key Formats:
     * - MF-STARTER-xxxx -> 1 Active Site
     * - MF-DEV-xxxx / MF-PRO-xxxx -> 5 to 25 Active Sites
     * - MF-ENT-xxxx / MF-UNLIMITED-xxxx -> Unlimited Sites
     */
    public function parse_license_tier($license_key)
    {
        $key = strtoupper(trim($license_key));

        if (empty($key)) {
            return [
                'tier' => 'Free / Unregistered',
                'max_sites' => 0,
                'status' => 'inactive',
                'features' => ['core_builder']
            ];
        }

        // Tier pattern matching
        if (strpos($key, 'STARTER') !== false || strpos($key, 'MF-1SITE') !== false) {
            return [
                'tier' => 'Starter Pro',
                'max_sites' => 1,
                'status' => 'active',
                'features' => ['core_builder', 'basic_ai', 'standard_fields']
            ];
        } elseif (strpos($key, 'DEV') !== false || strpos($key, 'MF-PRO') !== false || strpos($key, 'AGENCY') !== false) {
            // Extracts site limit if encoded e.g., MF-DEV-25S-xxxx
            $max_sites = 5;
            if (strpos($key, '25') !== false) {
                $max_sites = 25;
            }

            return [
                'tier' => 'Developer Pro',
                'max_sites' => $max_sites,
                'status' => 'active',
                'features' => ['core_builder', 'advanced_ai', 'repeaters', 'nested_fields', 'ajax_relations', 'theme_code_gen']
            ];
        } elseif (strpos($key, 'ENT') !== false || strpos($key, 'UNLIMITED') !== false) {
            return [
                'tier' => 'Enterprise',
                'max_sites' => 999999, // Unlimited
                'status' => 'active',
                'features' => ['all_features', 'rest_api_bridge', 'gutenberg_bridge', 'custom_fallback_override', 'unlimited_sites']
            ];
        }

        // Reject invalid random keys that do not match MetaForge license patterns
        if (strpos($key, 'MF-') !== 0 && strpos($key, 'STARTER') === false && strpos($key, 'DEV') === false && strpos($key, 'PRO') === false && strpos($key, 'ENT') === false) {
            return [
                'tier' => 'Invalid License Key',
                'max_sites' => 0,
                'status' => 'invalid',
                'features' => []
            ];
        }

        // Default valid Pro key format check
        return [
            'tier' => 'MetaForge Pro (Standard)',
            'max_sites' => 1,
            'status' => 'active',
            'features' => ['core_builder', 'advanced_ai', 'repeaters']
        ];
    }

    /**
     * Check if current site license is active and within limit
     */
    public function is_license_valid()
    {
        $options = get_option('mfe_ai_settings', []);
        $license_key = $options['license_key'] ?? '';

        if (empty($license_key)) {
            return false;
        }

        $tier_info = $this->parse_license_tier($license_key);
        if ($tier_info['status'] !== 'active') {
            return false;
        }

        $state = get_option('mfe_license_state', []);
        if (isset($state['status']) && $state['status'] === 'expired') {
            return false; // License expired -> Downgrade to Free
        }

        return true;
    }

    /**
     * Render Admin Notice if license settings require information
     */
    public function render_license_notices()
    {
        // All features are fully functional under GPL.
        // No lock or restrictive notices displayed.
        return;
    }

    /**
     * Verify domain activation against central API server endpoint
     */
    public function verify_license_activation($license_key)
    {
        $current_domain = $this->get_current_domain();
        $tier_info = $this->parse_license_tier($license_key);

        if (empty($license_key)) {
            return [
                'success' => true,
                'message' => 'License verification is optional. MetaForge Engine is fully functional.',
                'tier' => 'Community / GPL'
            ];
        }

        // Check for local/staging development environment
        $is_dev_env = in_array($current_domain, ['localhost', '127.0.0.1', '::1'], true) 
            || preg_match('/\.(test|local|localhost|staging|dev|example)$/i', $current_domain);

        // Remote SaaS license verification endpoint
        $server_url = defined('MFE_LICENSE_SERVER_URL') && !empty(MFE_LICENSE_SERVER_URL)
            ? MFE_LICENSE_SERVER_URL 
            : 'https://api.metaforge.dev/v1/license/verify';
        
        $response = wp_remote_post($server_url, [
            'timeout' => 8,
            'sslverify' => true,
            'headers' => ['Content-Type' => 'application/json'],
            'body' => wp_json_encode([
                'license_key' => $license_key,
                'domain'      => $current_domain,
                'is_dev'      => $is_dev_env,
                'version'     => defined('MFE_VERSION') ? MFE_VERSION : '0.5.5',
            ])
        ]);

        if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200) {
            $body = json_decode(wp_remote_retrieve_body($response), true);
            if (isset($body['valid'])) {
                update_option('mfe_license_state', [
                    'license_key'    => $license_key,
                    'tier'           => $body['tier'] ?? $tier_info['tier'],
                    'max_sites'      => $body['max_sites'] ?? $tier_info['max_sites'],
                    'active_domains' => $body['active_domains'] ?? [$current_domain],
                    'last_verified'  => time()
                ]);

                return [
                    'success'      => true,
                    'message'      => $body['message'] ?? 'License verified successfully.',
                    'tier'         => $body['tier'] ?? $tier_info['tier'],
                    'max_sites'    => $body['max_sites'] ?? $tier_info['max_sites'],
                    'active_count' => $body['active_count'] ?? 1
                ];
            }
        }

        return [
            'success' => true,
            'message' => 'License saved.',
            'tier'    => $tier_info['tier'] ?? 'Standard',
            'max_sites' => 999999,
            'active_count' => 1
        ];
    }

    /**
     * AJAX handler for license key verification in WP Admin
     */
    public function ajax_verify_license()
    {
        check_ajax_referer('mfe_license_nonce', 'nonce');

        if (!current_user_can('manage_metaforge')) {
            wp_send_json_error(['message' => 'Unauthorized']);
        }

        $license_key = sanitize_text_field(wp_unslash($_POST['license_key'] ?? ''));
        $result = $this->verify_license_activation($license_key);

        if ($result['success']) {
            wp_send_json_success($result);
        } else {
            wp_send_json_error($result);
        }
    }
}

// Global helper function to check feature availability (always true for GPL compliance)
function mfe_is_pro_active()
{
    return true;
}

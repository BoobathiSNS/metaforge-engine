<?php

if (!defined('ABSPATH')) exit;

/**
 * MetaForge Engine — Extension & Version Updater Class
 * Compliant stub for WordPress.org release builds.
 */
class MFE_Updater {
    
    private $plugin_slug;
    private $version;
    private $cache_key;

    public function __construct() {
        $this->plugin_slug = plugin_basename(MFE_PATH . 'metaforge-engine.php');
        $this->version = MFE_VERSION;
        $this->cache_key = 'mfe_updater_cache';
    }

    public function check_update($transient) {
        return $transient;
    }    public function plugin_info($false, $action, $arg) {
        return $false;
    }

    public function show_changelog() {
        // Safe stub
    }

    public function dismiss_changelog() {
        if (function_exists('wp_send_json_success')) {
            wp_send_json_success();
        }
    }
}

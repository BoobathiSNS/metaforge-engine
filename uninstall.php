<?php
/**
 * MetaForge Engine — Uninstall Handler
 *
 * Runs automatically when the plugin is permanently deleted from the WordPress admin.
 * Removes the MU-plugin stub drop-in, capabilities, and cached transients.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// 1. Remove MU-plugin fallback stub file
if (defined('WPMU_PLUGIN_DIR')) {
    $stub_file = WPMU_PLUGIN_DIR . '/metaforge-stub.php';
    if (file_exists($stub_file) && wp_is_writable($stub_file)) {
        wp_delete_file($stub_file);
    }
}

// 2. Remove capability from administrator role
$role = get_role('administrator');
if ($role && $role->has_cap('manage_metaforge')) {
    $role->remove_cap('manage_metaforge');
}

// 3. Clear transient caches
delete_transient('metaforge_all_field_groups_cache');
delete_transient('metaforge_github_updater');

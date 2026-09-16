<?php
/**
 * Plugin Name: MetaForge Engine
 * Description: AI-powered custom fields, simplified.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: SearchNScore Solutions Pvt Ltd
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: metaforge-engine
 */

if (!defined('ABSPATH'))
    exit;

define('MFE_PATH', plugin_dir_path(__FILE__));
define('MFE_URL', plugin_dir_url(__FILE__));
define('MFE_VERSION', '1.0.0');

// --- AUTO-DEACTIVATE PRO WHEN ENGINE IS DEACTIVATED ---
// WordPress-compliant: warn the user, then auto-deactivate Pro if Engine is turned off
register_deactivation_hook( __FILE__, 'mfe_on_engine_deactivation' );
function mfe_on_engine_deactivation() {
    if (!function_exists('is_plugin_active')) {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
    }
    if ( is_plugin_active( 'metaforge-pro/metaforge-pro.php' ) ) {
        deactivate_plugins( 'metaforge-pro/metaforge-pro.php' );
        set_transient( 'mfe_pro_auto_deactivated', true, 30 );
    }
}

// Show notice after auto-deactivation
function mfe_pro_deactivated_notice() {
    if ( get_transient( 'mfe_pro_auto_deactivated' ) ) {
        delete_transient( 'mfe_pro_auto_deactivated' );
        echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html__('MetaForge Pro was automatically deactivated because it requires MetaForge Engine to function.', 'metaforge-engine') . '</p></div>';
    }
}
add_action( 'admin_notices', 'mfe_pro_deactivated_notice' );

// --- CLASS AUTOLOADER ---
spl_autoload_register(function ($class) {
    if (strpos($class, 'MFE_') !== 0) {
        return;
    }

    $raw_name = substr($class, 4);
    $normalized_name = str_replace('_', '', $raw_name);

    $directories = [
        MFE_PATH . 'core/',
        MFE_PATH . 'fields/',
        MFE_PATH . 'ai/',
        MFE_PATH . 'admin/',
        MFE_PATH . 'api/',
        MFE_PATH . 'blocks/',
    ];

    $candidates = [
        $raw_name . '.php',
        $normalized_name . '.php',
    ];

    foreach ($directories as $dir) {
        foreach ($candidates as $candidate) {
            $file = $dir . $candidate;
            if (file_exists($file)) {
                require_once $file;
                return;
            }
        }
    }
});

if (defined('WP_CLI') && WP_CLI && file_exists(MFE_PATH . 'core/CLICommand.php')) {
    require_once MFE_PATH . 'core/CLICommand.php';
}

/**
 * Extensible helper for Pro add-on activation check.
 */
if (!function_exists('mfe_is_pro_active')) {
    function mfe_is_pro_active() {
        return defined('MFE_PRO_VERSION') || (bool) apply_filters('mfe_is_pro_active', false);
    }
}

// --- CAPABILITY BOOTSTRAP --- 
// Idempotent function: safely grants manage_metaforge to administrators
function mfe_sync_capabilities()
{
    $roles_to_grant = ['administrator'];
    foreach ($roles_to_grant as $role_name) {
        $role = get_role($role_name);
        if ($role && !$role->has_cap('manage_metaforge')) {
            $role->add_cap('manage_metaforge');
        }
    }
}


register_activation_hook(__FILE__, 'mfe_sync_capabilities');
add_action('init', 'mfe_sync_capabilities');

register_deactivation_hook(__FILE__, function () {
    $admin = get_role('administrator');
    if ($admin)
        $admin->remove_cap('manage_metaforge');
});
// ----------------------------

// --- REGISTER CORE CPT ---
function mfe_register_core_cpts()
{
    // Field Groups store
    register_post_type('mfe_field_group', [
        'labels' => ['name' => 'Field Groups', 'singular_name' => 'Field Group'],
        'public' => false,
        'show_ui' => false,
        'capability_type' => 'post',
        'capabilities' => ['create_posts' => 'do_not_allow'],
        'map_meta_cap' => true,
        'hierarchical' => false,
        'supports' => ['title'],
    ]);

    // Options Page value store
    register_post_type('mfe_options_store', [
        'labels' => ['name' => 'Options Store', 'singular_name' => 'Options Store'],
        'public' => false,
        'show_ui' => false,
        'capability_type' => 'post',
        'capabilities' => ['create_posts' => 'do_not_allow'],
        'map_meta_cap' => true,
        'hierarchical' => false,
        'supports' => ['title'],
    ]);
}
add_action('init', 'mfe_register_core_cpts');
// -------------------------

// Launch Upgraders Early
new MFE_Migrations();

// Initialize field registry with core field types
MFE_Field_Registry::register_core_field_types();

// Developer Public API functions
require_once MFE_PATH . 'api/functions.php';

// Core Services
new MFE_Loader();
new MFE_SchemaGenerator();
new MFE_FallbackContent();

// REST API — always init (runs on rest_api_init hook internally)
new MFE_RestController();

// Block Bridge — always init (runs on init hook internally)
new MFE_BlockBridge();

// Core Custom Post Types, Taxonomies, and Ordering managers
new MFE_PostTypeManager();
new MFE_TaxonomyManager();
if (class_exists('MFE_TaxonomyOrderManager')) {
    new MFE_TaxonomyOrderManager();
}
new MFE_PostOrderManager();

if (is_admin() || wp_doing_ajax()) {

    // Admin Services
    new MFE_OptionsPageManager();
    new MFE_RoleManager();
    new MFE_ImportExport();
    new MFE_AISettings();
    new MFE_LayoutAssistant();

}

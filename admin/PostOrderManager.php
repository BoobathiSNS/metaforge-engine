<?php

if (!defined('ABSPATH')) {
    exit;
}

class MFE_PostOrderManager
{
    private $settings_key = 'mfe_post_order_settings';

    public function __construct()
    {
        add_action('admin_menu', [$this, 'admin_menu'], 20);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_scripts']);
        
        // AJAX for saving the order
        add_action('wp_ajax_mfe_update_post_order', [$this, 'ajax_update_post_order']);
        
        // Frontend/Backend sorting filter
        add_action('pre_get_posts', [$this, 'apply_custom_order'], 99);
    }

    public function enqueue_scripts($hook)
    {
        if (strpos($hook, 'mfe_reorder_') === false) {
            return;
        }

        wp_enqueue_script('mfe-sortable-js');
        wp_enqueue_script('mfe-post-order-js', MFE_URL . 'assets/js/post-order.js', ['jquery', 'mfe-sortable-js'], MFE_VERSION, true);
        wp_localize_script('mfe-post-order-js', 'mfeOrderConfig', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('mfe_post_order_nonce')
        ]);
    }

    public function admin_menu()
    {
        // 1. Main Settings Page (hidden from sidebar, accessible via header nav)
        add_submenu_page(
            null,
            'Post Order',
            'Post Order',
            'manage_metaforge',
            'mfe_post_order',
            [$this, 'settings_page']
        );

        // 2. Dynamic Re-order Submenus
        $settings = get_option($this->settings_key, []);
        $enabled_types = $settings['enabled_post_types'] ?? [];

        if (!empty($enabled_types)) {
            foreach ($enabled_types as $post_type) {
                $pt_obj = get_post_type_object($post_type);
                if (!$pt_obj) continue;

                add_submenu_page(
                    'edit.php?post_type=' . $post_type,
                    'Re-order ' . $pt_obj->labels->name,
                    'Re-order',
                    'edit_posts', // Standard WP capability for editing posts
                    'mfe_reorder_' . $post_type,
                    function() use ($post_type, $pt_obj) {
                        $this->reorder_page($post_type, $pt_obj);
                    }
                );
            }
        }
    }

    public function register_settings()
    {
        register_setting('mfe_post_order_group', $this->settings_key, [$this, 'sanitize_settings']);
    }

    public function sanitize_settings($input)
    {
        $sanitized = [];
        $sanitized['enabled_post_types'] = is_array($input['enabled_post_types'] ?? null) ? array_map('sanitize_key', $input['enabled_post_types']) : [];
        $sanitized['auto_apply'] = isset($input['auto_apply']) ? '1' : '0';
        $sanitized['admin_auto_apply'] = isset($input['admin_auto_apply']) ? '1' : '0';

        return $sanitized;
    }

    /**
     * Settings Page UI
     */
    public function settings_page()
    {
        if (!current_user_can('manage_metaforge')) return;

        $settings = get_option($this->settings_key, [
            'enabled_post_types' => [],
            'auto_apply' => '0',
            'admin_auto_apply' => '0'
        ]);

        $post_types = get_post_types(['public' => true], 'objects');
        unset($post_types['attachment']); 

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice query flag.
        $saved = (isset($_GET['settings-updated']) && sanitize_text_field(wp_unslash($_GET['settings-updated'])) === 'true');
        ?>
        <div class="wrap mfe-wrap">
            <?php MFE_AdminHeader::render_top_bar('post_order'); ?>
            <form action="options.php" method="post">
                <?php 
                settings_fields('mfe_post_order_group');
                wp_nonce_field('mfe_post_order_nonce', 'mfe_post_order_nonce_field');
                ?>

                <div class="mfe-top-bar">
                    <div class="mfe-top-bar-left">
                        <h1>Post Types Order Settings</h1>
                    </div>
                    <div class="mfe-top-bar-right">
                        <a href="?page=metaforge" class="mfe-btn-secondary">← Back</a>
                        <button type="submit" class="mfe-btn-primary">
                            <span class="dashicons dashicons-saved"></span> Save Settings
                        </button>
                    </div>
                </div>

                <?php if ($saved): ?>
                    <div class="mfe-notice-success"><p>Settings saved.</p></div>
                <?php endif; ?>


                <div class="mfe-builder-wrap" style="margin-top: 20px;">
                    <div class="mfe-card">
                        <div class="mfe-card-header">
                            <div class="mfe-card-header-left">General Settings</div>
                        </div>
                        <div class="mfe-card-body">
                            <!-- Enabled Post Types -->
                            <div class="mfe-setting-row">
                                <div class="mfe-setting-label">
                                    Post Types
                                    <small>Select post types to enable re-ordering.</small>
                                </div>
                                <div class="mfe-setting-input">
                                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 10px;">
                                        <?php foreach ($post_types as $pt): ?>
                                            <label style="display: flex; align-items: center; cursor: pointer; font-weight: 500; color: #334155;">
                                                <input type="checkbox" name="mfe_post_order_settings[enabled_post_types][]" 
                                                    value="<?php echo esc_attr($pt->name); ?>" 
                                                    style="margin-right: 10px;"
                                                    <?php checked(in_array($pt->name, $settings['enabled_post_types'])); ?> />
                                                <?php echo esc_html($pt->label); ?>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Options -->
                            <div class="mfe-setting-row" style="border-bottom:none;">
                                <div class="mfe-setting-label">
                                    Options
                                    <small>Configure how order is applied.</small>
                                </div>
                                <div class="mfe-setting-input">
                                    <label class="mfe-switch" style="margin-bottom: 12px; display: flex; align-items: center; cursor: pointer; font-weight: 500; color: #334155;">
                                        <input type="checkbox" name="mfe_post_order_settings[auto_apply]" value="1" 
                                            style="margin-right: 10px;"
                                            <?php checked($settings['auto_apply'], '1'); ?> />
                                        <span>Auto Apply to Frontend Queries</span>
                                    </label>
                                    <label class="mfe-switch" style="display: flex; align-items: center; cursor: pointer; font-weight: 500; color: #334155;">
                                        <input type="checkbox" name="mfe_post_order_settings[admin_auto_apply]" value="1" 
                                            style="margin-right: 10px;"
                                            <?php checked($settings['admin_auto_apply'], '1'); ?> />
                                        <span>Auto Apply to WordPress Admin Lists</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
            <?php MFE_AdminHeader::render_footer(); ?>
        </div>
        <?php
    }

    /**
     * Re-order Interface UI
     */
    public function reorder_page($post_type, $pt_obj)
    {
        if (!current_user_can('edit_posts')) return;

        $posts = get_posts([
            'post_type' => $post_type,
            'posts_per_page' => -1,
            'orderby' => 'menu_order',
            'order' => 'ASC',
            'post_status' => 'any'
        ]);
        ?>
        <div class="wrap mfe-wrap">
            <?php MFE_AdminHeader::render_top_bar('post_order'); ?>
            <div class="mfe-top-bar">
                <div class="mfe-top-bar-left">
                    <h1>Re-order <?php echo esc_html($pt_obj->labels->name); ?></h1>
                </div>
                <div class="mfe-top-bar-right">
                    <button id="mfe-save-order-btn" class="mfe-btn-primary">
                        <span class="dashicons dashicons-saved" style="margin-top:4px;"></span> Save Order
                    </button>
                </div>
            </div>

            <div class="mfe-builder-wrap">
                <div class="mfe-card">
                    <div class="mfe-card-body" style="padding:0;">
                        <ul id="mfe-reorder-list" class="mfe-sortable-list">
                            <?php if (empty($posts)): ?>
                                <li class="mfe-no-items">No items found for this post type.</li>
                            <?php else: ?>
                                <?php foreach ($posts as $p): ?>
                                    <li class="mfe-sortable-item" data-id="<?php echo absint($p->ID); ?>">
                                        <div class="mfe-sortable-handle">
                                            <span class="dashicons dashicons-move"></span>
                                        </div>
                                        <div class="mfe-sortable-title">
                                            <?php echo esc_html($p->post_title ?: '(no title)'); ?>
                                            <span class="mfe-item-id">#<?php echo absint($p->ID); ?></span>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
            </div>
            <?php MFE_AdminHeader::render_footer(); ?>
        </div>
        <?php
    }

    /**
     * AJAX handler for updating the order
     */
    public function ajax_update_post_order()
    {
        check_ajax_referer('mfe_post_order_nonce', 'nonce');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error(['message' => 'Permission denied.']);
        }

        $order = isset($_POST['order']) && is_array($_POST['order']) ? array_map('intval', wp_unslash($_POST['order'])) : [];

        if (empty($order)) {
            wp_send_json_error(['message' => 'No order data received.']);
        }

        global $wpdb;
        foreach ($order as $index => $post_id) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Batch menu_order update for post ordering.
            $wpdb->update(
                $wpdb->posts,
                ['menu_order' => $index],
                ['ID' => $post_id],
                ['%d'],
                ['%d']
            );
            clean_post_cache($post_id);
        }

        wp_send_json_success(['message' => 'Order saved successfully!']);
    }

    /**
     * Apply custom order to queries
     */
    public function apply_custom_order($query)
    {
        // Don't modify if suppressed or if orderby is already set manually in a specific way
        if ($query->get('mfe_suppress_sort')) return;

        $settings = get_option($this->settings_key, []);
        if (empty($settings['enabled_post_types'])) return;

        $post_type = $query->get('post_type');
        
        // Handle array of post types
        if (is_array($post_type)) {
            $is_enabled = false;
            foreach ($post_type as $pt) {
                if (in_array($pt, $settings['enabled_post_types'])) {
                    $is_enabled = true;
                    break;
                }
            }
        } else {
            $is_enabled = in_array($post_type, $settings['enabled_post_types']);
        }

        if (!$is_enabled) return;

        // Check if we should apply in admin
        if (is_admin()) {
            if (empty($settings['admin_auto_apply']) || $settings['admin_auto_apply'] !== '1') return;
            
            // Only apply to the main list table query in admin
            if (!$query->is_main_query()) return;
        } else {
            // Frontend
            if (empty($settings['auto_apply']) || $settings['auto_apply'] !== '1') return;
        }

        // Apply sorting
        $query->set('orderby', 'menu_order');
        $query->set('order', 'ASC');
    }
}

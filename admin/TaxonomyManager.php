<?php
if (!defined('ABSPATH')) exit;

class MFE_TaxonomyManager {

    private $form_error = null;

    public function __construct() {
        add_action('init', [$this, 'register_taxonomies']);
        add_action('admin_menu', [$this, 'admin_menu'], 25);
        add_action('admin_init', [$this, 'handle_submission']);
        add_action('wp_ajax_mfe_delete_taxonomy', [$this, 'ajax_delete']);
        add_action('wp_ajax_mfe_ai_generate_taxonomy', [$this, 'ajax_generate_taxonomy']);
    }

    public function register_taxonomies() {
        $taxs = get_option('mfe_taxonomies', []);
        foreach ($taxs as $tax) {
            $slug = sanitize_key($tax['slug'] ?? '');
            if (empty($slug)) continue;

            $singular = sanitize_text_field($tax['singular_label'] ?? 'Custom Taxonomy');
            $plural   = sanitize_text_field($tax['plural_label'] ?? $singular . 's');

            $labels = [
                'name'              => $plural,
                'singular_name'     => $singular,
                'search_items'      => 'Search ' . $plural,
                'all_items'         => 'All ' . $plural,
                'parent_item'       => 'Parent ' . $singular,
                'parent_item_colon' => 'Parent ' . $singular . ':',
                'edit_item'         => 'Edit ' . $singular,
                'update_item'       => 'Update ' . $singular,
                'add_new_item'      => 'Add New ' . $singular,
                'new_item_name'     => 'New ' . $singular . ' Name',
                'menu_name'         => $plural,
            ];

            $args = [
                'labels'            => $labels,
                'hierarchical'      => !empty($tax['hierarchical']),
                'public'            => !empty($tax['public']),
                'show_ui'           => !empty($tax['public']),
                'show_admin_column' => !empty($tax['show_admin_column']),
                'show_in_rest'      => !empty($tax['show_in_rest']),
                'query_var'         => true,
                'rewrite'           => ['slug' => $slug],
            ];

            $post_types = isset($tax['post_types']) && is_array($tax['post_types']) ? $tax['post_types'] : ['post'];

            register_taxonomy($slug, $post_types, $args);
        }
    }

    public function admin_menu() {
        add_submenu_page(
            'metaforge',
            'Taxonomies',
            'Taxonomies',
            'manage_metaforge',
            'mfe_taxonomies',
            [$this, 'admin_page']
        );

        add_submenu_page(
            null,
            'Add Taxonomy',
            'Add Taxonomy',
            'manage_metaforge',
            'mfe_taxonomies_add',
            '__return_null'
        );
    }

    public function admin_page() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only UI action parameter.
        $action = isset($_GET['action']) ? sanitize_key(wp_unslash($_GET['action'])) : '';
        
        if ($action === 'add' || $action === 'edit') {
            $this->render_form();
            return;
        }

        $this->render_list();
    }

    private function render_list()
    {
        require_once MFE_PATH . 'admin/TaxonomyListTable.php';
        $list_table = new MFE_TaxonomyListTable();
        $list_table->prepare_items();
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $search_val = isset($_REQUEST['s']) ? sanitize_text_field(wp_unslash($_REQUEST['s'])) : '';
        $is_empty = empty($list_table->items) && empty($search_val);
        ?>
        <div class="wrap mfe-wrap">
            <?php MFE_AdminHeader::render_top_bar('taxonomies'); ?>

            <?php
            ob_start();
            ?>
            <form method="get" class="mfe-search-form" style="width:260px;">
                <input type="hidden" name="page" value="mfe_taxonomies">
                <div class="mfe-search-wrap">
                    <span class="mfe-search-icon"><span class="dashicons dashicons-search"></span></span>
                    <input type="search" name="s" value="<?php echo esc_attr($search_val); ?>" placeholder="Search taxonomies...">
                    <button type="submit">Search</button>
                </div>
            </form>
            <?php
            $search_html = ob_get_clean();

            MFE_AdminHeader::render_sub_header('Taxonomies', admin_url('admin.php?page=mfe_taxonomies&action=add'), $search_html);
            ?>

            <?php if ($is_empty): ?>
                <?php MFE_AdminHeader::render_empty_state('taxonomies', admin_url('admin.php?page=mfe_taxonomies&action=add')); ?>
            <?php else: ?>
                <form method="get" class="mfe-list-form">
                    <input type="hidden" name="page" value="mfe_taxonomies">
                    <?php wp_nonce_field('mfe_bulk_taxonomies', 'mfe_bulk_taxonomies_nonce'); ?>
                    <?php $list_table->views(); ?>
                    <?php $list_table->display(); ?>
                </form>
            <?php endif; ?>

            <?php MFE_AdminHeader::render_footer(); ?>
        </div>
        <?php
    }

    public function handle_submission() {
        if (!isset($_GET['page']) || $_GET['page'] !== 'mfe_taxonomies') return;

        if (isset($_POST['mfe_save_tax'])) {
            check_admin_referer('mfe_save_tax_action', 'mfe_save_tax_nonce');

            if (!current_user_can('manage_metaforge')) {
                wp_die('You do not have sufficient permissions to access this page.');
            }

            $taxs  = get_option('mfe_taxonomies', []);
            $index = null;
            if (isset($_GET['slug']) && !empty($_GET['slug'])) {
                $search_slug = sanitize_key($_GET['slug']);
                foreach ($taxs as $i => $item) {
                    if (($item['slug'] ?? '') === $search_slug) {
                        $index = $i;
                        break;
                    }
                }
            } elseif (isset($_GET['index'])) {
                $index = intval($_GET['index']);
            }

            $new_tax = [
                'plural_label'      => sanitize_text_field(wp_unslash($_POST['plural_label'] ?? '')),
                'singular_label'    => sanitize_text_field(wp_unslash($_POST['singular_label'] ?? '')),
                'slug'              => sanitize_key(wp_unslash($_POST['slug'] ?? '')),
                'hierarchical'      => isset($_POST['hierarchical']) ? 1 : 0,
                'public'            => isset($_POST['public']) ? 1 : 0,
                'show_in_rest'      => isset($_POST['show_in_rest']) ? 1 : 0,
                'show_admin_column' => isset($_POST['show_admin_column']) ? 1 : 0,
                'post_types'        => isset($_POST['post_types']) && is_array($_POST['post_types']) ? array_map('sanitize_text_field', wp_unslash($_POST['post_types'])) : [],
            ];

            $existing_slugs = array_column($taxs, 'slug');
            if ($index !== null && isset($taxs[$index])) {
                $current_slug = $taxs[$index]['slug'];
                $existing_slugs = array_diff($existing_slugs, [$current_slug]);
            } else {
                $current_slug = '';
            }

            if (empty($new_tax['slug'])) {
                $this->form_error = "⚠️ Slug cannot be empty.";
            } elseif (in_array($new_tax['slug'], $existing_slugs) || ($new_tax['slug'] !== $current_slug && taxonomy_exists($new_tax['slug']))) {
                $this->form_error = "⚠️ A Taxonomy with this slug already exists. Please use a unique slug to prevent conflicts.";
            }

            if (!$this->form_error) {
                if ($index !== null && isset($taxs[$index])) {
                    $taxs[$index] = $new_tax;
                } else {
                    $taxs[] = $new_tax;
                    $index = array_key_last($taxs);
                }
                update_option('mfe_taxonomies', $taxs);
                // Flush caches so field groups using taxonomy fields pick up changes immediately
                delete_transient('mfe_all_field_groups_cache');
                flush_rewrite_rules();
                wp_safe_redirect(admin_url('admin.php?page=mfe_taxonomies&action=edit&slug=' . urlencode($new_tax['slug']) . '&saved=true'));
                exit;
            }
        }
    }

    private function render_form() {
        $taxs  = get_option('mfe_taxonomies', []);
        $index = null;
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only UI parameters.
        if (isset($_GET['slug']) && !empty($_GET['slug'])) {
            $search_slug = sanitize_key(wp_unslash($_GET['slug']));
            foreach ($taxs as $i => $item) {
                if (($item['slug'] ?? '') === $search_slug) {
                    $index = $i;
                    break;
                }
            }
        } elseif (isset($_GET['index'])) {
            $index = intval(wp_unslash($_GET['index']));
        }
        $tax   = ($index !== null && isset($taxs[$index])) ? $taxs[$index] : [];
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice query parameter.
        if (isset($_GET['saved']) && sanitize_text_field(wp_unslash($_GET['saved'])) === 'true') {
            $saved = true;
        }

        // phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verified prior to setting form_error if submitted.
        if ($error && isset($_POST['mfe_save_tax'])) {
            $plural            = sanitize_text_field(wp_unslash($_POST['plural_label'] ?? ''));
            $singular          = sanitize_text_field(wp_unslash($_POST['singular_label'] ?? ''));
            $slug              = sanitize_key(wp_unslash($_POST['slug'] ?? ''));
            $hierarchical      = isset($_POST['hierarchical']) ? 1 : 0;
            $public            = isset($_POST['public']) ? 1 : 0;
            $rest              = isset($_POST['show_in_rest']) ? 1 : 0;
            $show_admin_column = isset($_POST['show_admin_column']) ? 1 : 0;
            $pts               = isset($_POST['post_types']) && is_array($_POST['post_types']) ? array_map('sanitize_text_field', wp_unslash($_POST['post_types'])) : [];
        } else {
        // phpcs:enable WordPress.Security.NonceVerification.Missing
            $plural            = $tax['plural_label'] ?? '';
            $singular          = $tax['singular_label'] ?? '';
            $slug              = $tax['slug'] ?? '';
            $hierarchical      = $tax['hierarchical'] ?? 1;
            $public            = $tax['public'] ?? 1;
            $rest              = $tax['show_in_rest'] ?? 1;
            $show_admin_column = $tax['show_admin_column'] ?? 1;
            $pts               = $tax['post_types'] ?? ['post'];
        }

        // Get all post types to allow assigning taxonomy to them
        $all_post_types = get_post_types(['public' => true], 'objects');
        if (isset($all_post_types['attachment'])) {
            unset($all_post_types['attachment']);
        }

        $is_edit = $index !== null;
        ?>
        <div class="wrap mfe-wrap">
            <?php MFE_AdminHeader::render_top_bar('taxonomies'); ?>
            <form method="post">
                <?php wp_nonce_field('mfe_save_tax_action', 'mfe_save_tax_nonce'); ?>
                
                <div class="mfe-top-bar">
                    <div class="mfe-top-bar-left">
                         <h1><?php echo $is_edit ? 'Edit Taxonomy' : 'Add Taxonomy'; ?></h1>
                        <?php if (!empty($error)): ?>
                            <span style="display:inline-flex;align-items:center;gap:5px;background:#fef3c7;color:#92400e;border:1px solid #f59e0b;border-radius:5px;padding:4px 10px;font-size:12px;font-weight:600;margin-left:15px;">
                                <span class="dashicons dashicons-warning" style="font-size:14px;width:14px;height:14px;"></span>
                                <?php echo esc_html($error); ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="mfe-top-bar-right">
                        <a href="?page=mfe_taxonomies" class="mfe-btn-secondary">← Back</a>
                        <button type="submit" name="mfe_save_tax" class="mfe-btn-primary">
                            <span class="dashicons dashicons-saved"></span> Save Taxonomy
                        </button>
                    </div>
                </div>

                <?php if (isset($saved)): ?>
                    <div class="mfe-notice-success"><p>Taxonomy saved.</p></div>
                <?php endif; ?>

                <div class="mfe-builder-wrap" style="margin-top: 20px;">
                    <?php if (!$is_edit): ?>
                    <!-- AI Assistant Card -->
                    <div class="mfe-card mfe-ai-assistant-card" style="margin-bottom: 20px; border: 1px dashed #c084fc; background: linear-gradient(135deg, #faf5ff, #f3e8ff);">
                        <div class="mfe-card-header" style="border-bottom: 1px solid #e9d5ff;">
                            <div class="mfe-card-header-left" style="color: #6b21a8; display: flex; align-items: center; gap: 8px;">
                                <span class="dashicons dashicons-admin-network" style="color: #a855f7;"></span>
                                <strong>AI Taxonomy Generator</strong>
                            </div>
                        </div>
                        <div class="mfe-card-body">
                            <p style="margin: 0 0 12px 0; color: #581c87; font-size: 13px;">
                                Describe the taxonomy you want to create, and the AI will auto-populate the labels, post type associations, and settings for you!
                            </p>
                            <div style="display: flex; gap: 10px; align-items: center;">
                                <input type="text" id="mfe-ai-tax-prompt" placeholder="e.g., 'Genres for movies and TV shows, hierarchical like categories'..." style="flex-grow: 1; border: 1px solid #c084fc; border-radius: 4px; padding: 8px 12px; font-size: 13px;">
                                <button type="button" id="mfe-ai-tax-generate-btn" class="mfe-btn-primary" style="background: #8b5cf6; border-color: #7c3aed; height: 35px; display: inline-flex; align-items: center; gap: 6px; padding: 0 12px;">
                                    <span class="dashicons dashicons-admin-network" style="font-size: 16px; width: 16px; height: 16px; margin-top: 2px;"></span> Generate Config
                                </button>
                            </div>
                            <div id="mfe-ai-tax-status" style="margin-top: 8px; font-size: 12px; display: none;"></div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="mfe-card">
                        <div class="mfe-card-header">
                            <div class="mfe-card-header-left">General Settings</div>
                        </div>
                        <div class="mfe-card-body">
                            <div class="mfe-setting-row">
                                <div class="mfe-setting-label">Plural Label <small>e.g. Genres</small></div>
                                <div class="mfe-setting-input">
                                    <input type="text" name="plural_label" value="<?php echo esc_attr($plural); ?>" required>
                                </div>
                            </div>
                            <div class="mfe-setting-row">
                                <div class="mfe-setting-label">Singular Label <small>e.g. Genre</small></div>
                                <div class="mfe-setting-input">
                                    <input type="text" name="singular_label" value="<?php echo esc_attr($singular); ?>" required>
                                </div>
                            </div>
                            <div class="mfe-setting-row">
                                <div class="mfe-setting-label">Slug <small>e.g. genres (No spaces)</small></div>
                                <div class="mfe-setting-input">
                                    <input type="text" name="slug" value="<?php echo esc_attr($slug); ?>" required>
                                </div>
                            </div>
                            <div class="mfe-setting-row" style="border-bottom:none;">
                                <div class="mfe-setting-label">Post Types <small>Attach this taxonomy to:</small></div>
                                <div class="mfe-setting-input">
                                    <?php foreach ($all_post_types as $pt): ?>
                                    <label style="display:inline-block; width:150px; margin-bottom:10px;">
                                        <input type="checkbox" name="post_types[]" value="<?php echo esc_attr($pt->name); ?>" <?php echo in_array($pt->name, $pts) ? 'checked' : ''; ?>>
                                        <?php echo esc_html($pt->label); ?>
                                    </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mfe-card">
                        <div class="mfe-card-header">
                            <div class="mfe-card-header-left">Advanced Configuration</div>
                        </div>
                        <div class="mfe-card-body">
                            <div class="mfe-setting-row" style="border-bottom:none;">
                                <div class="mfe-setting-label">Options</div>
                                <div class="mfe-setting-input">
                                    <label class="mfe-switch" style="margin-bottom:10px;">
                                        <input type="checkbox" name="public" value="1" <?php checked($public, 1); ?>>
                                        <span>Public (Visible on frontend)</span>
                                    </label><br>
                                    <label class="mfe-switch" style="margin-bottom:10px;">
                                        <input type="checkbox" name="hierarchical" value="1" <?php checked($hierarchical, 1); ?>>
                                        <span>Hierarchical (Like Categories, instead of Tags)</span>
                                    </label><br>
                                    <label class="mfe-switch" style="margin-bottom:10px;">
                                        <input type="checkbox" name="show_admin_column" value="1" <?php checked($show_admin_column, 1); ?>>
                                        <span>Show Admin Column in post lists</span>
                                    </label><br>
                                    <label class="mfe-switch">
                                        <input type="checkbox" name="show_in_rest" value="1" <?php checked($rest, 1); ?>>
                                        <span>Enable Block Editor &amp; REST API</span>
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

    public function ajax_generate_taxonomy() {
        check_ajax_referer('mfe_taxonomy_generation_nonce', 'nonce');
        if (!current_user_can('manage_metaforge')) {
            wp_send_json_error(['message' => 'Unauthorized']);
        }

        $prompt = sanitize_text_field(wp_unslash($_POST['prompt'] ?? ''));
        if (empty($prompt)) {
            wp_send_json_error(['message' => 'Please provide a prompt.']);
        }

        $client = new MFE_APIClient();
        if (!$client->is_ready()) {
            wp_send_json_error(['message' => 'AI is not configured. Please set your API key in MetaForge -> AI Settings.']);
        }

        $all_post_types = get_post_types(['public' => true], 'objects');
        $pt_list = [];
        foreach ($all_post_types as $pt) {
            $pt_list[] = $pt->name;
        }

        $system_prompt = "You are a WordPress developer assistant.
Your task is to generate custom taxonomy registration configuration based on the user's prompt.
Respond ONLY with a valid raw JSON object. Do not include markdown blocks.
JSON format:
{
  \"plural_label\": \"Genres\",
  \"singular_label\": \"Genre\",
  \"slug\": \"genre\",
  \"hierarchical\": 1,
  \"public\": 1,
  \"show_admin_column\": 1,
  \"show_in_rest\": 1,
  \"post_types\": [\"post\"]
}
In post_types, select relevant values from: " . implode(', ', $pt_list);

        $response = $client->generate($system_prompt, "Generate a taxonomy for: " . $prompt, true);

        if (is_wp_error($response)) {
            wp_send_json_error(['message' => $response->get_error_message()]);
        }

        $response = trim($response);
        if (strpos($response, '```json') === 0) {
            $response = trim(substr($response, 7, -3));
        } elseif (strpos($response, '```') === 0) {
            $response = trim(substr($response, 3, -3));
        }

        $decoded = json_decode($response, true);
        if (!$decoded || empty($decoded['slug'])) {
            wp_send_json_error(['message' => 'Failed to parse AI response.']);
        }

        $decoded = map_deep($decoded, 'sanitize_text_field');
        wp_send_json_success($decoded);
    }

    public function delete_taxonomy_completely($slug) {
        $slug = sanitize_key($slug);
        if (empty($slug)) {
            return false;
        }

        // 1. Remove from mfe_taxonomies option
        $taxs = get_option('mfe_taxonomies', []);
        $found = false;
        foreach ($taxs as $index => $tax) {
            if (isset($tax['slug']) && $tax['slug'] === $slug) {
                unset($taxs[$index]);
                $found = true;
                break;
            }
        }

        if ($found) {
            update_option('mfe_taxonomies', array_values($taxs));
        }

        // 2. Unregister taxonomy from WP runtime
        if (taxonomy_exists($slug)) {
            unregister_taxonomy($slug);
        }

        // 3. Remove taxonomy from mfe_taxonomy_order_settings
        $order_settings = get_option('mfe_taxonomy_order_settings', []);
        if (isset($order_settings['enabled_taxonomies']) && is_array($order_settings['enabled_taxonomies'])) {
            if (in_array($slug, $order_settings['enabled_taxonomies'], true)) {
                $order_settings['enabled_taxonomies'] = array_values(array_diff($order_settings['enabled_taxonomies'], [$slug]));
                update_option('mfe_taxonomy_order_settings', $order_settings);
            }
        }

        // 4. Clean up Field Group location rules referencing this taxonomy
        $field_groups = get_posts([
            'post_type'      => 'mfe_field_group',
            'posts_per_page' => -1,
            'post_status'    => 'any',
        ]);
        foreach ($field_groups as $fg) {
            $config = get_post_meta($fg->ID, '_mfe_group_config', true);
            if (is_array($config) && !empty($config['location_rules'])) {
                $rule_groups_changed = false;
                $new_location_rules = [];
                foreach ($config['location_rules'] as $rule_group) {
                    $new_rule_group = [];
                    foreach ($rule_group as $rule) {
                        if (($rule['param'] ?? '') === 'taxonomy' && ($rule['value'] ?? '') === $slug) {
                            $rule_groups_changed = true;
                        } else {
                            $new_rule_group[] = $rule;
                        }
                    }
                    if (!empty($new_rule_group)) {
                        $new_location_rules[] = $new_rule_group;
                    }
                }
                if ($rule_groups_changed) {
                    $config['location_rules'] = $new_location_rules;
                    update_post_meta($fg->ID, '_mfe_group_config', $config);
                }
            }
        }

        // 5. Clear field groups cache transient
        delete_transient('mfe_all_field_groups_cache');

        // 6. Flush rewrite rules
        flush_rewrite_rules();

        return $found;
    }

    public function ajax_delete() {
        check_ajax_referer('mfe_delete_tax_nonce', 'nonce');
        
        if (!current_user_can('manage_metaforge')) {
            wp_send_json_error(['message' => 'Unauthorized']);
        }

        $slug = isset($_POST['slug']) ? sanitize_key($_POST['slug']) : '';
        if (empty($slug)) {
            wp_send_json_error(['message' => 'Invalid taxonomy slug.']);
        }

        $success = $this->delete_taxonomy_completely($slug);
        if ($success) {
            wp_send_json_success();
        }

        wp_send_json_error(['message' => 'Taxonomy not found or could not be deleted.']);
    }
}
